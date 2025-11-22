<?php
// Enable error reporting for debugging (Disable in production)
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

session_start(); // Start session for CSRF protection

require "db.php"; 

// Set charset to prevent issues
$conn->set_charset("utf8mb4");

// Generate CSRF Token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle contact form submission
$form_message = '';
$form_type = '';
$debug_info = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    // CSRF Check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $form_message = 'Security validation failed. Please refresh and try again.';
        $form_type = 'error';
    } else {
        // Validate and sanitize inputs
        if (empty($_POST['name']) || empty($_POST['email']) || empty($_POST['subject']) || empty($_POST['message'])) {
            $form_message = 'Please fill in all required fields.';
            $form_type = 'error';
        } else {
            $name = trim($_POST['name']);
            $email = trim($_POST['email']);
            $phone = isset($_POST['phone']) && !empty($_POST['phone']) ? trim($_POST['phone']) : NULL;
            $subject = trim($_POST['subject']);
            $message = trim($_POST['message']);
            
            // Prepare SQL with Prepared Statements
            $sql = "INSERT INTO contacts (name, email, phone, subject, message, status, created_at) VALUES (?, ?, ?, ?, ?, 'unread', NOW())";
            
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);
                
                if ($stmt->execute()) {
                    $form_message = 'Thank you for contacting us! We will get back to you soon. (ID: ' . $stmt->insert_id . ')';
                    $form_type = 'success';
                    
                    // Clear POST data to prevent resubmission
                    header("Location: index.php?success=1#contact");
                    exit();
                } else {
                    $form_message = 'Error: ' . $stmt->error;
                    $form_type = 'error';
                }
                $stmt->close();
            } else {
                $form_message = 'Database error: Unable to prepare statement.';
                $form_type = 'error';
            }
        }
    }
}

// Show success message from redirect
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $form_message = 'Thank you for contacting us! We will get back to you soon.';
    $form_type = 'success';
}

// Fetch system settings
$settings = [];
$settings_query = $conn->query("SELECT setting_key, setting_value FROM system_settings");
if ($settings_query) {
    while ($row = $settings_query->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

$site_name = $settings['site_name'] ?? 'Kaushalya Academy';
$site_description = $settings['site_description'] ?? 'Learn, Grow, Succeed with our comprehensive online learning platform';
$contact_email = $settings['contact_email'] ?? 'support@kaushalyaacademy.com';
$contact_phone = $settings['contact_phone'] ?? '+977-9800000000';
$contact_address = $settings['contact_address'] ?? 'Kathmandu, Nepal';
$hero_title = $settings['hero_title'] ?? 'Learn Skills From Anywhere, Anytime';
$hero_subtitle = $settings['hero_subtitle'] ?? 'Join thousands of students learning new skills online with our comprehensive courses.';
$footer_about = $settings['footer_about'] ?? $site_description;
$facebook_url = $settings['facebook_url'] ?? '#';
$twitter_url = $settings['twitter_url'] ?? '#';
$linkedin_url = $settings['linkedin_url'] ?? '#';
$instagram_url = $settings['instagram_url'] ?? '#';


// Fetch featured courses
$featured_courses = $conn->query("
    SELECT c.*, u.name as instructor_name,
           COUNT(e.id) as enrollment_count,
           AVG(COALESCE(e.progress, 0)) as avg_progress,
           COUNT(l.id) as lesson_count
    FROM courses c 
    LEFT JOIN users u ON c.created_by = u.id 
    LEFT JOIN enrollments e ON c.id = e.course_id
    LEFT JOIN lessons l ON c.id = l.course_id
    WHERE c.is_active = 1 
    GROUP BY c.id 
    ORDER BY enrollment_count DESC, c.created_at DESC 
    LIMIT 6
");

// Fetch categories with course counts
$categories = $conn->query("
    SELECT 
        cat.id,
        cat.name as category,
        cat.slug,
        cat.icon,
        cat.color,
        cat.description,
        COUNT(c.id) as course_count
    FROM categories cat
    LEFT JOIN courses c ON cat.id = c.category_id AND c.is_active = 1
    WHERE cat.is_active = 1
    GROUP BY cat.id
    HAVING course_count > 0
    ORDER BY cat.display_order ASC, course_count DESC
");

// Fetch homepage features
$homepage_features = $conn->query("
    SELECT * FROM homepage_features 
    WHERE is_active = 1 
    ORDER BY display_order ASC
");

// Fetch testimonials
$testimonials = $conn->query("
    SELECT * FROM testimonials 
    WHERE is_active = 1 
    ORDER BY display_order ASC, created_at DESC 
    LIMIT 6
");

// Include Header
include 'includes/header.php';
?>

    <!-- Hero -->
    <section class="hero">
        <div class="hero-container">
            <div class="hero-content">
                <h1><?= htmlspecialchars($hero_title) ?></h1>
                <p><?= htmlspecialchars($hero_subtitle) ?></p>
                
                <div class="hero-actions">
                    <a href="#courses" class="btn btn-primary" style="padding: 0.9rem 1.8rem;">
                        <i class="fas fa-play"></i>
                        View Courses
                    </a>
                    <a href="login.php" class="btn" style="padding: 0.9rem 1.8rem; color: white; border: 2px solid white; background: rgba(255,255,255,0.1);">
                        Get Started
                    </a>
                </div>
            </div>
            
            <div class="hero-image">
                <img src="one.jpg" alt="Students learning">
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="section" id="features">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Why Choose Our Platform?</h2>
                <p class="section-subtitle">Experience the best online learning with features designed for your success</p>
            </div>
            
            <div class="features-grid">
                <?php if ($homepage_features && $homepage_features->num_rows > 0): ?>
                    <?php while ($feature = $homepage_features->fetch_assoc()): ?>
                        <div class="feature-card">
                            <div class="feature-icon">
                                <i class="<?= htmlspecialchars($feature['icon']) ?>"></i>
                            </div>
                            <h3><?= htmlspecialchars($feature['title']) ?></h3>
                            <p><?= htmlspecialchars($feature['description']) ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <!-- Fallback if no features in database -->
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <h3>Expert Instructors</h3>
                        <p>Learn from industry professionals with years of experience</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Courses -->
    <section class="section section-alt" id="courses">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Featured Courses</h2>
                <p class="section-subtitle">Explore our most popular courses designed by industry experts</p>
            </div>
            
            <div class="courses-grid">
                <?php if ($featured_courses && $featured_courses->num_rows > 0): ?>
                    <?php while ($course = $featured_courses->fetch_assoc()): ?>
                        <a href="course_detail.php?id=<?= $course['id'] ?>" class="course-card">
                            <div class="course-image">
                                <?php if ($course['thumbnail'] && file_exists($course['thumbnail'])): ?>
                                    <img src="<?= htmlspecialchars($course['thumbnail']) ?>" alt="<?= htmlspecialchars($course['title']) ?>">
                                <?php else: ?>
                                    <i class="fas fa-book-open"></i>
                                <?php endif; ?>
                            </div>
                            
                            <div class="course-content">
                                <div class="course-meta">
                                    <span><i class="fas fa-user"></i> <?= htmlspecialchars($course['instructor_name'] ?? 'Instructor') ?></span>
                                    <span><i class="fas fa-users"></i> <?= $course['enrollment_count'] ?></span>
                                </div>
                                
                                <h3 class="course-title"><?= htmlspecialchars($course['title']) ?></h3>
                                <p class="course-description"><?= htmlspecialchars(substr($course['description'], 0, 90)) ?>...</p>
                                
                                <div class="course-footer">
                                    <span class="course-price">$<?= number_format($course['price'], 2) ?></span>
                                    <span class="btn btn-primary btn-small">View Details</span>
                                </div>
                            </div>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 3rem;">
                        <i class="fas fa-book-open" style="font-size: 4rem; color: var(--text-light); margin-bottom: 1rem;"></i>
                        <h3>No courses available yet</h3>
                        <p>Check back soon for exciting new courses!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Categories -->
    <section class="section" id="categories">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Browse Categories</h2>
                <p class="section-subtitle">Find courses in your area of interest</p>
            </div>
            
            <div class="categories-grid">
                <?php if ($categories && $categories->num_rows > 0): ?>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <div class="category-card" style="--category-color: <?= htmlspecialchars($cat['color']) ?>;">
                            <div class="category-icon" style="background: <?= htmlspecialchars($cat['color']) ?>;">
                                <i class="<?= htmlspecialchars($cat['icon']) ?>"></i>
                            </div>
                            <h3><?= htmlspecialchars($cat['category']) ?></h3>
                            <p><?= $cat['course_count'] ?> Course<?= $cat['course_count'] != 1 ? 's' : '' ?></p>
                            <?php if ($cat['description']): ?>
                                <small style="color: #6b7280; font-size: 0.85rem;"><?= htmlspecialchars($cat['description']) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="section section-alt" id="testimonials">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">What Our Students Say</h2>
                <p class="section-subtitle">Hear from our successful students who achieved their learning goals</p>
            </div>
            
            <div class="testimonials-grid">
                <?php if ($testimonials && $testimonials->num_rows > 0): ?>
                    <?php while ($testimonial = $testimonials->fetch_assoc()): ?>
                        <div class="testimonial-card">
                            <i class="fas fa-quote-right quote-icon"></i>
                            <div class="testimonial-content">
                                <p class="testimonial-text">"<?= htmlspecialchars($testimonial['message']) ?>"</p>
                                
                                <div class="testimonial-author">
                                    <div class="author-avatar">
                                        <?php if ($testimonial['avatar'] && file_exists($testimonial['avatar'])): ?>
                                            <img src="<?= htmlspecialchars($testimonial['avatar']) ?>" alt="<?= htmlspecialchars($testimonial['name']) ?>">
                                        <?php else: ?>
                                            <?= strtoupper(substr($testimonial['name'], 0, 1)) ?>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="author-info">
                                        <h4><?= htmlspecialchars($testimonial['name']) ?></h4>
                                        <p><?= htmlspecialchars($testimonial['position']) ?></p>
                                        <?php if ($testimonial['rating']): ?>
                                            <div class="rating">
                                                <?php for ($i = 0; $i < 5; $i++): ?>
                                                    <i class="fas fa-star<?= $i < $testimonial['rating'] ? '' : '-o' ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 3rem;">
                        <i class="fas fa-comments" style="font-size: 4rem; color: var(--text-light); margin-bottom: 1rem;"></i>
                        <h3>No testimonials yet</h3>
                        <p>Check back soon to see what our students are saying!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Contact -->
    <section class="section" id="contact">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Get in Touch</h2>
                <p class="section-subtitle">Have questions? We'd love to hear from you</p>
            </div>

            <div class="contact-section">
                <!-- Contact Info -->
                <div class="contact-info">
                    <h2>Get in touch</h2>
                    <p>Use our contact form for all information requests or contact us directly using the contact information below.</p>
                    <p>Feel free to get in touch with us via email or phone</p>
                    
                    <div class="contact-details">
                        <div class="contact-item">
                            <h3>
                                <i class="fas fa-map-marker-alt"></i>
                                Our Office Location
                            </h3>
                            <p><?= htmlspecialchars($site_name) ?><br>
                            <?= htmlspecialchars($contact_address) ?></p>
                        </div>
                        
                        <div class="contact-item">
                            <h3>
                                <i class="fas fa-envelope"></i>
                                Email Address
                            </h3>
                            <p><?= htmlspecialchars($contact_email) ?></p>
                        </div>
                        
                        <div class="contact-item">
                            <h3>
                                <i class="fas fa-phone-alt"></i>
                                Phone Number
                            </h3>
                            <p><?= htmlspecialchars($contact_phone) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="contact-form-container">
                    <?php if ($form_message): ?>
                        <div class="form-message <?= $form_type ?>">
                            <i class="fas fa-<?= $form_type === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                            <?= htmlspecialchars($form_message) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" id="contactForm">
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Full Name *</label>
                                <input type="text" id="name" name="name" required 
                                       placeholder="Enter your full name"
                                       value="<?= isset($_POST['name']) && $form_type === 'error' ? htmlspecialchars($_POST['name']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" required 
                                       placeholder="your.email@example.com"
                                       value="<?= isset($_POST['email']) && $form_type === 'error' ? htmlspecialchars($_POST['email']) : '' ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" 
                                       placeholder="+977-9800000000"
                                       value="<?= isset($_POST['phone']) && $form_type === 'error' ? htmlspecialchars($_POST['phone']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="subject">Subject *</label>
                                <input type="text" id="subject" name="subject" required 
                                       placeholder="What is this regarding?"
                                       value="<?= isset($_POST['subject']) && $form_type === 'error' ? htmlspecialchars($_POST['subject']) : '' ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="message">Message *</label>
                            <textarea id="message" name="message" required 
                                      placeholder="Tell us more about your inquiry..."><?= isset($_POST['message']) && $form_type === 'error' ? htmlspecialchars($_POST['message']) : '' ?></textarea>
                        </div>

                        <button type="submit" name="contact_submit" value="1" class="submit-btn">
                            <i class="fas fa-paper-plane"></i> Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

<?php 
// Include Footer
include 'includes/footer.php'; 
$conn->close(); 
?>
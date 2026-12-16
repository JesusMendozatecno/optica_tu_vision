<?php
/**
 * Óptica Tu Visión — Texts in ENGLISH
 */

return [
    // Navigation
    'nav_home'      => 'Home',
    'nav_catalog'   => 'Catalog',
    'nav_discounts' => 'My discounts',
    'nav_contact'   => 'Contact',
    'nav_about'     => 'About us',

    // Accounts
    'btn_login'     => 'Log in',
    'btn_register'  => 'Sign up',
    'btn_logout'    => 'Log out',
    'btn_panel'     => 'Dashboard',
    'btn_account'   => 'My account',

    // Language
    'lang_label'    => 'Language',

    // Home / advertising
    'hero_eyebrow'    => 'Real promotions and discounts',
    'hero_title'      => 'Your vision deserves to look good',
    'hero_subtitle'   => 'Scan, sign up and discover the best discounts on prescription glasses, sunglasses, contacts and accessories. The discount applies when you register.',
    'btn_see_promo'   => 'See promotions',
    'btn_whatsapp'    => 'Ask via WhatsApp',
    'featured_title'  => 'Featured products',
    'featured_all'    => 'See full catalog',
    'categories_title'=> 'Categories',
    'promos_title'    => 'Current promotions',
    'benefits_title'  => 'Why Óptica Tu Visión?',
    'benefit_1'       => 'Real discounts',
    'benefit_1_d'     => 'Coupons, promotions and prices with guaranteed savings.',
    'benefit_2'       => 'Personal attention',
    'benefit_2_d'     => 'We advise you via WhatsApp anywhere in the country.',
    'benefit_3'       => 'Guaranteed quality',
    'benefit_3_d'     => 'Recognized brands and lenses with warranty.',
    'benefit_4'       => 'Verified reviews',
    'benefit_4_d'     => 'Real opinions from our customers with stars.',

    // Product
    'from_price'      => 'From',
    'save'            => 'Save',
    'view_product'    => 'View product',
    'in_stock'        => 'In stock',
    'out_stock'       => 'Out of stock',
    'reviews_count'   => 'reviews',
    'rating_of'       => 'out of 5',

    // Catalog
    'search_placeholder' => 'Search by name or brand...',
    'filter_category'    => 'Category',
    'filter_price'       => 'Price range',
    'filter_discount'    => 'On sale only',
    'order'              => 'Sort by',
    'order_featured'     => 'Featured',
    'order_price_asc'    => 'Price: low to high',
    'order_price_desc'   => 'Price: high to low',
    'order_newest'       => 'Newest',
    'order_rating'       => 'Top rated',
    'all'                => 'All',
    'no_results'         => 'No products found.',
    'clear_filters'      => 'Clear filters',

    // Reviews
    'your_rating'     => 'Your rating',
    'write_review'    => 'Rate this product',
    'already_reviewed'=> 'You already rated this product.',
    'login_to_review' => 'Log in to rate.',
    'no_reviews'      => 'No reviews yet. Be the first to rate!',
    'reviews_title'   => 'Reviews',

    // Discounts
    'my_discounts'    => 'My discounts',
    'my_coupons'      => 'My coupons',
    'my_points'       => 'My points',
    'copy_code'       => 'Copy code',
    'copied'          => 'Copied!',
    'valid_until'     => 'Valid until',
    'no_coupons'      => 'You have no coupons yet.',
    'points_pending'  => 'Coming soon: earn points with your purchases.',

    // WhatsApp / contact
    'wa_default'      => 'Hello, I am interested in your products and discounts.',
    'wa_product'      => 'Hello, I am interested in this product:',
    'contact_title'   => 'Contact',
    'contact_name'    => 'Name',
    'contact_email'   => 'Email',
    'contact_phone'   => 'Phone',
    'contact_message' => 'Message',
    'send'            => 'Send message',
    'sent_ok'         => 'Message sent! We will reply soon.',
    'address'         => 'Address',
    'hours'           => 'Hours',
    'phone'           => 'Phone',

    // Register / login
    'reg_fullname'    => 'Full name',
    'reg_email'       => 'Email',
    'reg_phone'       => 'Phone',
    'reg_password'    => 'Password',
    'reg_confirm'     => 'Confirm password',
    'reg_terms'       => 'I accept the privacy policies',
    'reg_submit'      => 'Create my account',
    'reg_have_account'=> 'Already have an account?',
    'reg_no_account'  => "Don't have an account?",
    'login_title'     => 'Log in',
    'login_submit'    => 'Enter',
    'forgot'          => 'Forgot my password',
    'recover_title'   => 'Recover password',
    'recover_send'    => 'Send recovery link',

    // Common errors
    'err_required'    => 'All fields are required.',
    'err_fullname'    => 'Name must be between 2 and 100 characters.',
    'err_email'       => 'Enter a valid email.',
    'err_password'    => 'Password must be at least 6 characters.',
    'err_match'       => 'Passwords do not match.',
    'err_generic'     => 'Something went wrong. Try again.',
    'err_email_taken' => 'This email is already registered.',
    'err_signup_disabled' => 'Email registration is disabled in Supabase. Enable it under Authentication → Providers → Email.',
    'err_email_delivery'  => 'Supabase could not send the confirmation email. Check SMTP or the email provider settings.',
    'err_signup_profile'  => 'Supabase could not create the profile. Check the profiles table and signup trigger.',
    'err_terms'       => 'You must accept the privacy policies.',
    'err_phone'       => 'Enter a valid phone with 7 to 15 digits.',
    'show_password'   => 'Show password',
    'hide_password'   => 'Hide password',
    'err_credentials' => 'Invalid email or password.',
    'err_too_many'    => 'Too many attempts. Wait a minute.',
    'err_not_config'  => 'Supabase not configured. Copy .env.example to .env and follow docs/setup-supabase.md',

    // Success
    'success_registered' => 'Account created successfully! Your discount awaits you in My Discounts.',
    'success_login'      => 'Logged in successfully.',
    'success_logout'     => 'Logged out.',
    'reg_check_email'    => 'Check your email to confirm your account, then log in.',
    'recover_sent'       => 'If the email exists, you will receive a link to recover your password.',

    // Product detail / catalog
    'related_title'   => 'You may also like',
    'review_success'  => 'Thanks for your rating!',
    'apply'           => 'Apply',
    'prev'            => 'Previous',
    'next'            => 'Next',
    'results'         => 'products found',
    'details'         => 'Product details',
    'see_all_reviews' => 'See reviews',
    'your_review'     => 'Your review',

    // My discounts (client)
    'discounts_intro'  => 'Here are the discounts and coupons available for you. Copy the code and show it at the optical store or mention it when asking via WhatsApp.',
    'available_coupons'=> 'Available coupons',
    'coupon_uses'      => 'Uses left',
    'unlimited'        => 'Unlimited',
    'expired'          => 'Expired',
    'active'           => 'Active',
    'no_discounts_yet' => 'No coupons available yet. Come back soon!',
    'my_redemptions'   => 'My redemptions',
    'no_redemptions'   => 'You have not redeemed any coupon yet.',
    'how_it_works'     => 'How does it work?',
    'step1'            => 'Pick a coupon',
    'step1_d'          => 'Copy the code of the coupon you want to use.',
    'step2'            => 'Ask via WhatsApp',
    'step2_d'          => 'Write us mentioning the code and the product you want.',
    'step3'            => 'Save',
    'step3_d'          => 'We apply your discount at the time of your purchase at the store.',
    'points_balance'   => 'Points balance',
    'soon'             => 'Coming soon',

    // Contact page
    'contact_info'     => 'Contact information',
    'write_us'         => 'Write to us',
    'form_success'     => 'Message sent! We will reply soon.',
    'contact_hours'    => 'Opening hours',
    'location'         => 'Location',

    // About
    'about_title'      => 'About Óptica Tu Visión',
    'about_mission'    => 'Our mission',
    'about_mission_d'  => 'To take care of your vision with quality products, personalized attention and the best prices on the market.',
    'about_vision'     => 'Our vision',
    'about_vision_d'   => 'To be the trusted optical store for thousands of families, combining tradition, technology and real promotions.',
    'about_values'     => 'Our values',
    'value1'           => 'Quality',
    'value1_d'         => 'We only work with recognized brands and certified lenses.',
    'value2'           => 'Honesty',
    'value2_d'         => 'Transparent prices with VAT included and real discounts.',
    'value3'           => 'Closeness',
    'value3_d'         => 'We serve you via WhatsApp anywhere in the country.',
    'value4'           => 'Experience',
    'value4_d'         => 'Years of experience advising our customers.',

    // Store gallery (advertising)
    'gallery_title'      => 'Meet our optical store',
    'gallery_sub'        => 'This is what Óptica Tu Visión looks like inside: real facilities to serve you with confidence.',
    'gallery_reception'  => 'Our reception',
    'gallery_showroom'   => 'Showroom',
    'gallery_exam'       => 'Exam room',
    'gallery_optometrist'=> 'Optometry team',
    'gallery_visit'      => 'Visit us',

    // Footer
    'footer_about'    => 'Promotions, discounts and reviews of optical products.',
    'footer_quick'    => 'Quick links',
    'footer_contact'  => 'Contact',
    'footer_legal'    => 'Legal',
    'privacy'         => 'Privacy policies',
    'rights'          => 'All rights reserved.',
    'follow_us'       => 'Follow us',

    // 404
    '404_title'       => 'Page not found',
    '404_text'        => 'The page you are looking for does not exist or was moved.',
    '404_home'        => 'Back to home',
];

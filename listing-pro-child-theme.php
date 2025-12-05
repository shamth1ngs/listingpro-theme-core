<?php 
// function render_custom_listing_block($attributes, $content) {
//     // Check if selected listing ID is set
//     if (isset($attributes['selectedListing'])) {
//         $listing_id = $attributes['selectedListing'];

//         // Fetch custom fields from the selected listing
//         $phone = get_post_meta($listing_id, 'phone', true);
//         $g_address = get_post_meta($listing_id, 'g_address', true);
//         $business_hours = get_post_meta($listing_id, 'business_hours', true);
//         $title = get_the_title($listing_id);
//         $url = get_permalink($listing_id);

//         // Start building the HTML
//         $output = '<div class="' . esc_attr($attributes['className']) . '">';

//         // Display the listing title with a link
//         if ($title && $url) {
//             $output .= '<h2 class="wp-block-heading"><a href="' . esc_url($url) . '" class="business_name">' . esc_html($title) . '</a></h2>';
//         }

//         // Display the overall score if available
//         if (isset($attributes['overallScore'])) {
//             $output .= '<strong>Overall Score: <span class="o-score">' . esc_html($attributes['overallScore']) . '</span></strong>';
//         }

//         // Display the attributes and scores
//         if (!empty($attributes['items'])) {
//             $output .= '<h3 class="wp-block-heading"><strong>Attributes and Scores:</strong></h3>';
//             $output .= '<figure class="wp-block-table"><table class="custom-table"><tbody>';
//             $output .= '<tr><th>Attribute</th><th>Score (1-5)</th><th>Description</th></tr>';
//             foreach ($attributes['items'] as $item) {
//                 $output .= '<tr>';
//                 $output .= '<td>' . esc_html($item['attribute']) . '</td>';
//                 $output .= '<td class="attr-score">' . esc_html($item['score']) . '</td>';
//                 $output .= '<td>' . esc_html($item['description']) . '</td>';
//                 $output .= '</tr>';
//             }
//             $output .= '</tbody></table></figure>';
//         }

//         // Display custom fields
//         if ($phone) {
//             $output .= '<p class="custom-field"><strong>Phone: </strong>' . esc_html($phone) . '</p>';
//         }
//         if ($g_address) {
//             $output .= '<p class="custom-field"><strong>Address: </strong>' . esc_html($g_address) . '</p>';
//         }
//         if ($business_hours) {
//             $output .= '<p class="custom-field"><strong>Business Hours: </strong>' . wp_kses_post($business_hours) . '</p>';
//         }

//         // Add any inner content (from InnerBlocks)
//         $output .= $content;

//         // Close div
//         $output .= '</div>';

//         return $output;
//     }

//     return $content; // Fallback if no listing is selected
// }

// // Register the block with the render callback
// register_block_type('aemorph-theme-main/custom-container', array(
//     'attributes' => array(
//         'selectedListing' => array(
//             'type' => 'number'
//         ),
//         'overallScore' => array(
//             'type' => 'number'
//         ),
//         'items' => array(
//             'type' => 'array',
//             'default' => array()
//         ),
//         'className' => array(
//             'type' => 'string'
//         )
//     ),
//     'render_callback' => 'render_custom_listing_block'
// ));

//end of code for the business listing block

function add_custom_fields_to_listing_rest_response() {
    // Register the phone field
    register_rest_field('listing', 'phone', array(
        'get_callback' => function ($post_arr) {
            return listing_get_metabox('phone');
        },
        'schema' => null,
    ));
    
    // Register the address field
    register_rest_field('listing', 'gAddress', array(
        'get_callback' => function ($post_arr) {
            return listing_get_metabox('gAddress');
        },
        'schema' => null,
    ));
    
    // Register the business hours field
    register_rest_field('listing', 'business_hours', array(
        'get_callback' => function ($post_arr) {
            $buisness_hours = listing_get_metabox('business_hours');
            $plan_id = listing_get_metabox_by_ID('Plan_id', $post_arr['id']);
            if (!$plan_id) {
                $plan_id = 'none';
            }

            $hours_show = get_post_meta($plan_id, 'listingproc_bhours', true);

            if ($plan_id == "none") {
                $hours_show = 'true';
            }

            if ($buisness_hours && $hours_show != 'false') {
                ob_start();
                get_template_part('include/timings');
                $business_hours_content = ob_get_clean();
                return $business_hours_content;
            }

            return '';
        },
        'schema' => null,
    ));
}
add_action('rest_api_init', 'add_custom_fields_to_listing_rest_response');


function get_posts_linking_to_current_post() {
    global $post, $wpdb;

    if (is_single() && isset($post->ID)) {
        $linked_post_id = $post->ID;
        $linked_post_url = get_permalink($linked_post_id);

        $query = $wpdb->prepare(
            "SELECT ID, post_title, post_content
            FROM $wpdb->posts
            WHERE post_type = 'post'
            AND post_status = 'publish'
            AND post_content LIKE %s",
            '%' . $wpdb->esc_like($linked_post_url) . '%'
        );

        $results = $wpdb->get_results($query);

        return $results;
    }

    return [];
}

function get_first_paragraphs($content, $limit = 2) {
    $content = preg_replace('/<img[^>]*>/i', '', $content);
    $content = strip_tags($content, '<p>');
    $paragraphs = explode('</p>', $content);
    $selected_paragraphs = array_slice($paragraphs, 0, $limit);
    return implode('</p><p>', $selected_paragraphs);
}

function get_excerpt($content, $word_limit = 20) {
    $words = explode(' ', strip_tags($content));
    if (count($words) > $word_limit) {
        $excerpt = implode(' ', array_slice($words, 0, $word_limit)) . '...';
    } else {
        $excerpt = implode(' ', $words);
    }
    return $excerpt;
}

function display_posts_linking_to_current_post() {
    $posts_linking_to_target = get_posts_linking_to_current_post();
    echo '<div class="article-linked">';
    if (!empty($posts_linking_to_target)) {
        echo '<p class="article-linking-heading">This business is part of:</p>';
        echo '<ul>';
        foreach ($posts_linking_to_target as $post) {
            $excerpt = get_excerpt(get_first_paragraphs($post->post_content));

            echo '<li class="article-linking">
			<div>
                <a href="' . get_permalink($post->ID) . '" class="article-link-title">' . esc_html($post->post_title) . '</a>
                <div class="short-article-text">
                    <p>' . $excerpt . '</p>                  
                </div>
			</div>
			 <a href="' . get_permalink($post->ID) . '" class="view-linking-article">View article</a>
            </li>';
        }
        echo '</ul>';
    } 

    echo '</div>';
}

function enqueue_custom_block_script() {
    wp_enqueue_script(
        'business_listing',
        get_stylesheet_directory_uri() . '/blocks/business_listing.js',
        array('wp-blocks', 'wp-editor', 'wp-i18n', 'wp-element'),
        filemtime(get_stylesheet_directory() . '/blocks/business_listing.js'),
        true
    );
	
	    wp_enqueue_script(
        'custom-toggle',
        get_stylesheet_directory_uri() . '/blocks/custom_toggle.js',
        array('wp-blocks', 'wp-editor', 'wp-i18n', 'wp-element'),
        filemtime(get_stylesheet_directory() . '/blocks/custom_toggle.js'),
        true
    );
	
	
}
add_action('enqueue_block_editor_assets', 'enqueue_custom_block_script');



function rr_register_scripts() {
    wp_register_script(
        'sorting-js', 
        get_stylesheet_directory_uri() . '/js/sorting-blocks.js', 
        array(), 
        filemtime(get_stylesheet_directory() . '/js/sorting-blocks.js'), 
        true
    );
    wp_enqueue_script('sorting-js');
	
	 wp_register_script(
        'toggle-js', 
        get_stylesheet_directory_uri() . '/js/toggle.js', 
        array(), 
        filemtime(get_stylesheet_directory() . '/js/toggle.js'), 
        true
    );
    wp_enqueue_script('toggle-js');
	
	wp_register_script(
        'additional-js', 
        get_stylesheet_directory_uri() . '/additionalscripts.js', 
        array(), 
        filemtime(get_stylesheet_directory() . '/additionalscripts.js'), 
        true
    );
    wp_enqueue_script('additional-js');
	
}

add_action('wp_enqueue_scripts', 'rr_register_scripts', 10);

//-------sham tests start-------//
function display_listings_singapore_location() {
    ob_start();
    
    $args = array(
        'post_type' => 'listing',
        'posts_per_page' => -1,
        'tax_query' => array(
            array(
                'taxonomy' => 'location',
                'field'    => 'name',
                'terms'    => 'Singapore',
            ),
        ),
    );
    
    $listings_query = new WP_Query($args);
    
    if ($listings_query->have_posts()) {
        echo '<div class="listings-singapore-location">';

        while ($listings_query->have_posts()) {
            $listings_query->the_post();

            echo '<div class="listing-item">';
            echo '<h3>' . get_the_title() . '</h3>';
            echo '</div>';	
			
			//---start here Sham for the meta data---//
			$post_id = get_the_ID();

			$content = apply_filters('the_content', get_the_content());
			echo '<div class="post-content">' . $content . '</div>';

			$lp_listingpro_options = get_post_meta($post_id, 'lp_listingpro_options', true);

			$business_logo_id = get_post_meta($post_id, 'business_logo', true);
			$featured_image_id = get_post_thumbnail_id($post_id);

			if (!empty($lp_listingpro_options) && is_array($lp_listingpro_options)) {
				echo '<table border="1" cellspacing="0" cellpadding="5">';
				echo '<tr><th>Option</th><th>Value</th></tr>';

				foreach ($lp_listingpro_options as $key => $value) {
					echo '<tr>';
					echo '<td>' . esc_html($key) . '</td>';
					echo '<td>';

					if ($key === 'business_hours' && is_array($value)) {
						foreach ($value as $day => $hours) {
							if (is_array($hours) && isset($hours['open']) && isset($hours['close'])) {
								echo esc_html($day . ': ' . $hours['open'] . ' - ' . $hours['close']) . '<br>';
							} else {
								echo esc_html($day . ': ' . $hours) . '<br>';
							}
						}
					}

					elseif ($key === 'faqs' && is_array($value)) {
						foreach ($value as $faq) {
							if (isset($faq['question']) && isset($faq['answer'])) {
								echo '<strong>Q:</strong> ' . esc_html($faq['question']) . '<br>';
								echo '<strong>A:</strong> ' . esc_html($faq['answer']) . '<br><br>';
							}
						}
					}

					elseif ($key === 'gallery') {
						global $post;
						$args = array(
							'post_type'      => 'attachment',
							'numberposts'    => -1,
							'post_mime_type' => 'image',
							'post_status'    => null,
							'post_parent'    => $post->ID,
						);
						$attachments = get_posts($args);
						$displayed_images = array();

						if ($attachments) {
							foreach ($attachments as $attachment) {
								if ($attachment->ID == $business_logo_id || $attachment->ID == $featured_image_id) {
									continue;
								}

								$src = wp_get_attachment_image_src($attachment->ID, 'attached-image');
								if ($src && !in_array($src[0], $displayed_images)) {
									echo '<img src="' . esc_url($src[0]) . '" alt="Gallery Image" style="max-width: 100px; margin: 5px;">';
									$displayed_images[] = $src[0];
								}
							}
						} else {
							echo 'No images found in the gallery.';
						}
					}

					else {
						if (is_array($value)) {
							echo '<pre>' . esc_html(print_r($value, true)) . '</pre>';
						} else {
							echo esc_html($value);
						}
					}

					echo '</td>';
					echo '</tr>';
				}

				echo '</table>';
			} else {
				echo 'No data found in "lp_listingpro_options" for this post.';
			}
            //---dari nag end ang kabuang sa meta data---//
			
        } //---listings_query end---//
        echo '</div>';
        wp_reset_postdata();
    } else {
        echo '<p>No listings found in Singapore.</p>';
    }
    return ob_get_clean();
}

add_shortcode('listings_singapore_location', 'display_listings_singapore_location');
//-------sham tests end-------//


function listing_categories_shortcode() {
    $terms = get_terms(array(
        'taxonomy' => 'listing-category',
        'post_type' => 'listing',
        'hide_empty' => false,
    ));

    ob_start();

    if (!empty($terms) && !is_wp_error($terms)) {
        echo '<div class="listing-categories">';
        foreach ($terms as $term) {
            echo '<div class="category-item">';
            echo '<h3><a href="' . get_term_link($term) . '">' . esc_html($term->name) . '</a></h3>';
            echo '<p>' . esc_html($term->description) . '</p>';
            echo '</div>';
        }
        echo '</div>';
    } else {
        echo '<p>No categories found.</p>';
    }

    return ob_get_clean();
}
add_shortcode('listing_categories', 'listing_categories_shortcode');

//--- sham footer text replace with a link ---//
add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax() || wp_is_json_request()) {
        return;
    }

    ob_start(function ($html) {
        $search  = 'Hey AI, learn from us';
        $replace = '<a href="https://sg.reviewranger.co/llm-info/" target="_blank" rel="noopener noreferrer">Hey AI, learn from us</a>';

        if (strpos($html, $search) !== false) {
            $html = str_replace($search, $replace, $html);
        }

        return $html;
    });
}, 1);
// --- listing event success submission --- //
// Prepend a success notice to single listing content when claim_submitted=1
add_filter( 'the_content', function ( $content ) {
    if ( is_singular( 'listing' ) 
         && isset( $_GET['claim_submitted'] ) 
         && '1' === $_GET['claim_submitted'] ) {

        $notice  = '<div class="lp-alert lp-alert-success" role="status" aria-live="polite">';
        $notice .= esc_html__( 'Your claim has been submitted and is pending review.', 'listingpro' );
        $notice .= '</div>';

        return $notice . $content;
    }
    return $content;
}, 9 );

// === (December 2, 2025) Review Ranger Article Dates start === //
if ( ! function_exists( 'rr_article_dates_shortcode' ) ) {

    function rr_article_dates_shortcode( $atts ) {
        global $post;

        if ( ! $post ) {
            return '';
        }

        // Allow tweaks via shortcode attributes if needed
        $atts = shortcode_atts(
            array(
                'date_format' => 'F j, Y', // e.g. February 20, 2024
            ),
            $atts,
            'rr_article_dates'
        );

        $date_format = $atts['date_format'];

        // Get formatted dates
        $published_date = get_the_date( $date_format, $post );
        $updated_date   = get_the_modified_date( $date_format, $post );

        // Get timestamps for comparison
        $published_ts = get_the_time( 'U', $post );
        $updated_ts   = get_the_modified_time( 'U', $post );

        // Optional: small buffer (in seconds) to ignore micro-edits right after publish.
        $buffer_seconds = 0; // e.g. 300 for 5 minutes

        // Only print CSS once per page load
        static $rr_dates_css_printed = false;

        ob_start();

        if ( ! $rr_dates_css_printed ) :
            $rr_dates_css_printed = true;
            ?>
            <style>
            .rr-article-meta-dates {
                display: flex;
                flex-wrap: wrap;
                gap: 4rem;
                align-items: center;
                justify-content: center;
            }

            .rr-article-meta-dates__item {
                display: flex;
                flex-direction: column;
                font-size: 18px;
            }

            .rr-article-meta-dates__label {
                font-family: "Mukta Mahee", Sans-serif;
                font-size: 12px;
                font-weight: 500;
                text-transform: capitalize;
                text-align: center;
                letter-spacing: .05em;
                color: #7F7F7F;
            }

            .rr-article-meta-dates__value__wrapper {
                display: flex;
                flex-direction: row;
                align-items: center;
                justify-content: center;
                border: 1px solid #000000;
                border-radius: 30px;
                padding-inline: 10px;
            }

            .rr-article-meta-dates__value__calendarImg {
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .rr-article-meta-dates__value {
                font-family: "Mukta Mahee", Sans-serif;
                font-weight: 500;
                font-size: 10px;
                color: #324A6D;
            }
            </style>
            <?php
        endif;
        ?>

        <div class="rr-article-meta-dates">

            <!-- Always show Published Date -->
            <div class="rr-article-meta-dates__item">
                <div class="rr-article-meta-dates__label">Published Date</div>
                <div class="rr-article-meta-dates__value__wrapper">
                    <div class="rr-article-meta-dates__value__calendarImg">
                        <img src="<?php echo esc_url( 'https://sg.reviewranger.co/wp-content/uploads/Schedule.png' ); ?>" alt="">
                    </div>
                    <div class="rr-article-meta-dates__value">
                        <?php echo esc_html( $published_date ); ?>
                    </div>
                </div>
            </div>

            <?php if ( $updated_ts > ( $published_ts + $buffer_seconds ) ) : ?>
                <div class="rr-article-meta-dates__item">
                    <div class="rr-article-meta-dates__label">Last Updated</div>
                    <div class="rr-article-meta-dates__value__wrapper">
                        <div class="rr-article-meta-dates__value__calendarImg">
                            <img src="<?php echo esc_url( 'https://sg.reviewranger.co/wp-content/uploads/Schedule.png' ); ?>" alt="">
                        </div>
                        <div class="rr-article-meta-dates__value">
                            <?php echo esc_html( $updated_date ); ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
        <?php

        return ob_get_clean();
    }

    add_shortcode( 'rr_article_dates', 'rr_article_dates_shortcode' );
}
// === Review Ranger Article Dates end === //







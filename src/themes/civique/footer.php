<section class="stripe stripe-footer padded stripe-rule">
	<div class="container">
		<div class="row">
			<div class="col-md-3">
				<?php echo sprintf(
    	'<p><a href="%s"><img src="%s" title="%s logo"></a></p>',
    	esc_url(home_url("/")),
    	esc_url(civique_header_logo_url()),
    	esc_attr(get_bloginfo("name")),
    ); ?>
				<?php
    $city = trim((string) civique_get_theme_mod("location", "city"));
    $state = trim((string) civique_get_theme_mod("location", "state"));
    $postal_code = trim(
    	(string) civique_get_theme_mod("location", "postal_code"),
    );
    $region = trim("$state $postal_code");
    $locality = implode(", ", array_filter([$city, $region], "strlen"));
    $address_parts = array_filter(
    	[
    		trim((string) civique_get_theme_mod("location", "address_1")),
    		trim((string) civique_get_theme_mod("location", "address_2")),
    		$locality,
    	],
    	"strlen",
    );
    if ($address_parts): ?>
					<address>
						<strong><?php bloginfo("name"); ?></strong><br>
						<?php echo implode("<br>", array_map("esc_html", $address_parts)); ?>
					</address>
				<?php endif;
    ?>
				<?php
    $contact_phone = civique_get_theme_mod("contact", "contact_phone");
    if ($contact_phone != "") {
    	echo sprintf(
    		"<p>(%s) %s-%s</p>",
    		substr($contact_phone, 0, 3),
    		substr($contact_phone, 3, 3),
    		substr($contact_phone, 6, 4),
    	);
    }
    ?>
				<p><?php wp_loginout(); ?></p>
			</div>
			<div class="col-md-9">
				<h3><?php bloginfo("name"); ?></h3>
				<p><?php
    $description = get_bloginfo("description");
    echo wptexturize($description);
    ?></p>
				<ul class="inline">
					<?php wp_nav_menu([
     	"theme_location" => "footer-menu",
     	"container" => false,
     	"items_wrap" => '%3$s',
     	"fallback_cb" => "civique_page_menu_items",
     	"depth" => 1,
     ]); ?>
				</ul>
				<hr>
				<?php
    // should be fully qualified links
    $links = [
    	"twitter" => civique_get_theme_mod("social", "twitter"),
    	"facebook" => civique_get_theme_mod("social", "facebook"),
    	"instagram" => civique_get_theme_mod("social", "instagram"),
    	"email" => civique_get_theme_mod("social", "email"),
    ];

    $labels = [
    	"twitter" => __("Twitter", "civique"),
    	"facebook" => __("Facebook", "civique"),
    	"instagram" => __("Instagram", "civique"),
    	"email" => __("Email", "civique"),
    ];

    // if any social links are set, show the social section
    if (
    	!empty($links["twitter"]) ||
    	!empty($links["facebook"]) ||
    	!empty($links["instagram"]) ||
    	!empty($links["email"])
    ): ?>
					<ul class="social">
						<?php foreach ($links as $type => $value):

      	if (empty($value)) {
      		continue;
      	}
      	$url = $type === "email" ? "mailto:" . antispambot($value) : $value;
      	?>
							<li class="social__item">
								<a href="<?php echo esc_url(
        	$url,
        ); ?>" class="social__link social__link--<?php echo esc_attr(
	$type,
); ?>" target="_blank" rel="noopener noreferrer">
									<span class="social__icon dashicons dashicons-<?php echo esc_attr(
         	$type,
         ); ?>"></span>
									<span class="label"><?php echo esc_html($labels[$type]); ?></span>
								</a>
							</li>
						<?php
      endforeach; ?>
					</ul>
				<?php endif;
    ?>
				<p>&copy; <?php echo date("Y"); ?> <?php bloginfo("name"); ?></p>
				<p><?php printf(
    	esc_html__("Proudly powered by %s and %s.", "civique"),
    	'<a href="http://www.wordpress.org" target="_blank">WordPress</a>',
    	'<a href="https://github.com/uwacwy/civique" target="_blank">Civique for WordPress</a>',
    ); ?></p>
			</div>
		</div>
	</div>
</section>
<?php wp_footer(); ?>
</body>

</html>

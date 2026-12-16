<?php

//
//	front-page.php
//	--
//	a blog front-end that makes use of the front-page
//

get_header(); ?>
<?php if (get_header_image() != ""): ?>
	<?php
 $site_name = trim(get_bloginfo("name", "display"));
 $site_description = trim(get_bloginfo("description", "display"));
 $quick_menu = trim(
 	(string) wp_nav_menu([
 		"theme_location" => "front-page-quick-menu",
 		"container" => false,
 		"items_wrap" => '%3$s',
 		"depth" => 1,
 		"fallback_cb" => "civique_page_menu_items",
 		"echo" => false,
 	]),
 );
 $twitter = trim((string) civique_get_theme_mod("social", "twitter"));
 $facebook = esc_url(
 	trim((string) civique_get_theme_mod("social", "facebook")),
 	["http", "https"],
 );
 ?>
	<section class="stripe stripe-image-cover">
		<div class="image-cover" style="background-image: url('<?php header_image(); ?>')">
			<div class="container">
				<div class="row">
					<div class="col-md-8">
						<?php if ($site_name !== "" || $site_description !== ""): ?>
							<div class="height-100 position-relative">
								<div class="panel bottom">
									<?php if ($site_name !== ""): ?>
										<h2><?php echo esc_html($site_name); ?></h2>
									<?php endif; ?>
									<?php if ($site_description !== ""): ?>
										<p><?php echo esc_html($site_description); ?></p>
									<?php endif; ?>
								</div>
							</div>
						<?php endif; ?>
					</div>
					<?php if ($quick_menu !== "" || $twitter !== "" || $facebook !== ""): ?>
						<div class="col-md-4 hide-sm">
							<div class="height-100 position-relative">
								<div class="w-100 panel bottom">
									<h3><?php esc_html_e("Welcome", "civique"); ?></h3>
									<?php if ($quick_menu !== ""): ?>
										<ul class="minimize"><?php echo $quick_menu; ?></ul>
									<?php endif; ?>
									<?php if ($twitter !== "" || $facebook !== ""): ?>
										<ul class="social">
											<?php if ($twitter !== ""): ?>
												<li><a href="https://twitter.com/<?php echo rawurlencode(
            	$twitter,
            ); ?>" class="twitter-follow-button" data-show-count="false">Follow @<?php echo esc_html(
	$twitter,
); ?></a></li>
											<?php endif; ?>
											<?php if ($facebook !== ""): ?>
												<li><div class="fb-like" data-href="<?php echo $facebook; ?>" data-layout="button_count" data-action="like" data-show-faces="false" data-share="false"></div></li>
											<?php endif; ?>
										</ul>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</div>

		</div>
	</section>
<?php endif; ?>
<section class="stripe stripe-blog padded">
	<div class="container">
		<div class="row">
			<div class="col-md-8">
				<h2>News and Updates</h2>
				<?php get_template_part("loop"); ?>
			</div>
			<div class="col-md-4">
				<ul class="sidebar">
					<?php dynamic_sidebar("right-sidebar"); ?>
				</ul>
			</div>
		</div>
	</div>
</section>

<?php get_footer(); ?>

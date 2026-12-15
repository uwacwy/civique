<?php
//
//  helpers.php
//  --
//  small HTML helpers shared by the Civique Fundraiser widgets
//

if (!defined("ABSPATH")) {
	exit();
}

if (!class_exists("Civique_Fundraiser_Html")):
	class Civique_Fundraiser_Html
	{
		static function tag($name, $attributes = [], $content = "")
		{
			$attr_strs = [];
			foreach ($attributes as $key => $value) {
				// if boolean, like 'disabled' or 'checked'
				if (is_bool($value)) {
					if ($value) {
						$attr_strs[] = esc_attr($key);
					}
					continue;
				}

				$attr_strs[] = sprintf('%s="%s"', esc_attr($key), esc_attr($value));
			}
			return sprintf(
				'<%1$s %2$s>%3$s</%1$s>',
				esc_html($name),
				implode(" ", $attr_strs),
				$content,
			);
		}

		static function comment($text)
		{
			$is_multiline = strpos($text, "\n") !== false;
			$template = $is_multiline
				? implode("\n", ["<!--", "%s", "-->"])
				: "<!-- %s -->";

			// replace all '--' with typographic em dash to avoid breaking comment
			$text = str_replace("--", "—", $text);

			// replace '-->' with '==>' to avoid breaking comment
			$text = str_replace("-->", "==>", $text);

			return sprintf($template, $text);
		}
	}
endif;

if (!function_exists("civique_fundraiser_labeled_text_field")):
	function civique_fundraiser_labeled_text_field($label, $id, $name, $value)
	{
		return Civique_Fundraiser_Html::tag(
			"p",
			[],
			Civique_Fundraiser_Html::tag("label", ["for" => $id], esc_html($label)) .
				Civique_Fundraiser_Html::tag("input", [
					"class" => "widefat",
					"id" => $id,
					"name" => $name,
					"type" => "text",
					"value" => $value,
				]),
		);
	}
endif;

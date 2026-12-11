<?php
/*!
 * Running Cost for LiteCart
 * Shows what an electric product costs to run, from the watts in its "Power (watts)" attribute.
 *
 * (c) 2026 DIVELUX Inc. https://diveluxwellness.com/tools/
 * MIT License
 */

  class running_cost {

    const GROUP_CODE = 'power_watts';
    const DAYS = 30; // days in a month

  // "1500", "1,500 W", "1.5 kW" => watts. 0 when there is no usable number.
    public static function parse_watts($text) {

      if (!preg_match('#(\d[\d\s,]*(?:\.\d+)?)\s*(kw|w|watts?|kilowatts?)?(?![a-z])#i', trim((string)$text), $m)) return 0.0;

      $number = str_replace([' ', "\xc2\xa0"], '', $m[1]);

    // A comma is a thousands separator only before exactly three digits, otherwise a decimal comma.
      if (preg_match('#^\d{1,3}(,\d{3})+(\.\d+)?$#', $number)) {
        $number = str_replace(',', '', $number);
      } else {
        $number = str_replace(',', '.', rtrim($number, ','));
      }

      $watts = (float)$number;
      if (!empty($m[2]) && strtolower($m[2][0]) == 'k') $watts *= 1000;

      return $watts;
    }

    public static function number($text, $default, $max) {
      $text = str_replace(',', '.', trim((string)$text));
      if (!is_numeric($text)) return (float)$default;
      return max(0.0, min((float)$max, (float)$text));
    }

  // Energy and cost at full rated power.
    public static function calculate($watts, $hours, $price_kwh) {
      $kwh_day = $watts / 1000 * $hours;
      return [
        'kwh_day' => $kwh_day,
        'cost_day' => $kwh_day * $price_kwh,
        'cost_month' => $kwh_day * $price_kwh * self::DAYS,
      ];
    }

    public static function install() {

      $group_query = database::query(
        "select id from ". DB_TABLE_PREFIX ."attribute_groups
        where code = '". database::input(self::GROUP_CODE) ."'
        limit 1;"
      );

      if (database::fetch($group_query)) return;

      $now = date('Y-m-d H:i:s');

      database::query(
        "insert into ". DB_TABLE_PREFIX ."attribute_groups
        (code, sort, date_updated, date_created)
        values ('". database::input(self::GROUP_CODE) ."', 'priority', '". $now ."', '". $now ."');"
      );
      $group_id = (int)database::insert_id();

      $languages_query = database::query("select code from ". DB_TABLE_PREFIX ."languages;");
      while ($language = database::fetch($languages_query)) {
        database::query(
          "insert ignore into ". DB_TABLE_PREFIX ."attribute_groups_info
          (group_id, language_code, name)
          values (". $group_id .", '". database::input($language['code']) ."', 'Power (watts)');"
        );
      }
    }

    public static function uninstall() {

      $group_query = database::query(
        "select id from ". DB_TABLE_PREFIX ."attribute_groups
        where code = '". database::input(self::GROUP_CODE) ."'
        limit 1;"
      );

      if (!$group = database::fetch($group_query)) return;
      $group_id = (int)$group['id'];

      database::query("delete from ". DB_TABLE_PREFIX ."products_attributes where group_id = ". $group_id .";");
      database::query(
        "delete avi from ". DB_TABLE_PREFIX ."attribute_values_info avi
        join ". DB_TABLE_PREFIX ."attribute_values av on (av.id = avi.value_id)
        where av.group_id = ". $group_id .";"
      );
      database::query("delete from ". DB_TABLE_PREFIX ."attribute_values where group_id = ". $group_id .";");
      database::query("delete from ". DB_TABLE_PREFIX ."attribute_groups_info where group_id = ". $group_id .";");
      database::query("delete from ". DB_TABLE_PREFIX ."attribute_groups where id = ". $group_id ." limit 1;");
    }

  // $attributes is the product's attribute list (ref_product->attributes).
    public static function box($attributes, $price_kwh='0.18', $hours='4') {

      if (empty($attributes) || !is_array($attributes)) return '';

      $watts = 0.0;
      foreach ($attributes as $attribute) {
        if (!isset($attribute['code']) || $attribute['code'] != self::GROUP_CODE) continue;
        $text = trim((string)$attribute['custom_value']) !== '' ? $attribute['custom_value'] : $attribute['value_name'];
        if (($watts = self::parse_watts($text)) > 0) break;
      }

      if ($watts <= 0) return '';

      $price_kwh = self::number($price_kwh, 0.18, 100000);
      $hours = self::number($hours, 4, 24);
      $result = self::calculate($watts, $hours, $price_kwh);

      $currency = currency::$selected;
      $rate = (!empty($currency['value']) && $currency['value'] > 0) ? (float)$currency['value'] : 1.0;
      $money = function($amount) { return functions::escape_html(strip_tags(currency::format($amount, false))); };
      $num = function($n) { return rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.'); };
      $esc = function($s) { return functions::escape_html($s); };

      return '<div class="card running-cost" data-watts="'. $num($watts) .'" data-days="'. self::DAYS .'" data-currency="'. $esc($currency['code']) .'" data-decimals="'. (int)$currency['decimals'] .'" lang="'. $esc(language::$selected['code']) .'">' . PHP_EOL
           . '  <div class="card-body">' . PHP_EOL
           . '    <h3>'. $esc(language::translate('title_running_cost', 'Running Cost')) .'</h3>' . PHP_EOL
           . '    <p>'. $esc(strtr(language::translate('text_running_cost_power', 'Rated power: %watts W'), ['%watts' => $num($watts)])) .'</p>' . PHP_EOL
           . '    <div class="row">' . PHP_EOL
           . '      <div class="form-group col-xs-6"><label>'. $esc(language::translate('title_hours_per_day', 'Hours per day')) .'<input class="form-control rc-hours" type="number" min="0" max="24" step="any" inputmode="decimal" value="'. $num($hours) .'"></label></div>' . PHP_EOL
           . '      <div class="form-group col-xs-6"><label>'. $esc(language::translate('title_price_per_kwh', 'Price per kWh') .' ('. $currency['code'] .')') .'<input class="form-control rc-price" type="number" min="0" step="any" inputmode="decimal" value="'. $num($price_kwh / $rate) .'"></label></div>' . PHP_EOL
           . '    </div>' . PHP_EOL
           . '    <p aria-live="polite"><strong class="rc-month">'. $money($result['cost_month']) .'</strong> '. $esc(language::translate('text_per_month', 'per month'))
           . ' &middot; <span class="rc-day">'. $money($result['cost_day']) .'</span> '. $esc(language::translate('text_per_day', 'per day'))
           . ' &middot; <span class="rc-kwh">'. $num($result['kwh_day']) .'</span> kWh '. $esc(language::translate('text_per_day', 'per day')) .'</p>' . PHP_EOL
           . '    <p><small>'. $esc(language::translate('text_running_cost_note', 'Estimate at full rated power over 30 days. Products that switch on and off use less.')) .'</small></p>' . PHP_EOL
           . '  </div>' . PHP_EOL
           . '</div>' . PHP_EOL
           . '<script>(function(){document.querySelectorAll(".running-cost:not([data-ready])").forEach(function(b){'
           . 'b.dataset.ready="1";var h=b.querySelector(".rc-hours"),p=b.querySelector(".rc-price"),f=new Intl.NumberFormat(b.lang||"en",{style:"currency",currency:b.dataset.currency,minimumFractionDigits:+b.dataset.decimals,maximumFractionDigits:+b.dataset.decimals});'
           . 'function u(){var hv=Math.min(24,Math.max(0,parseFloat(h.value)||0)),pv=Math.max(0,parseFloat(p.value)||0),k=b.dataset.watts/1000*hv,d=k*pv;'
           . 'b.querySelector(".rc-kwh").textContent=+k.toFixed(3);b.querySelector(".rc-day").textContent=f.format(d);b.querySelector(".rc-month").textContent=f.format(d*b.dataset.days)}'
           . 'h.addEventListener("input",u);p.addEventListener("input",u)})})();</script>' . PHP_EOL;
    }
  }

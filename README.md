# Running Cost for LiteCart

Shows shoppers what an electric product costs to run. The box on the product page gives kWh per day and the cost per day and per month. Shoppers can change the hours and the electricity price.

## Install

1. Copy the contents of `public_html/` into your store folder.
2. Open the storefront once. The vMod creates an attribute group called "Power (watts)".
3. Edit a product, open Attributes, pick "Power (watts)" and type the rated power as a custom value: `321`, `1,500 W` and `1.5 kW` all work.
4. In vMods > Running Cost set your price per kWh (in your store currency) and the starting hours per day.

Products without that attribute show nothing. Uninstalling removes the attribute group and its values.

## The math

kWh per day = watts / 1000 x hours. Cost = kWh x price per kWh. A month is 30 days. The result assumes full rated power the whole time, so a product that cycles on and off (a fridge or a water chiller) will use less.

Tested with LiteCart 2.7.3, PHP 8.3, MariaDB 10.11. Works without JavaScript too, showing your starting values.

Made by [DIVELUX Wellness](https://diveluxwellness.com/tools/). MIT license. Written with AI assistance.

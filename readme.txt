=== Specifico - Product Specifications & Comparison for WooCommerce ===
Contributors: wpaxiom
Donate link: https://www.wpaxiom.com/donate
Tags: product specifications, product specs, specifications table, product comparison, product attributes
Requires at least: 5.8
Tested up to: 7.2
WC requires at least: 6.3
WC tested up to: 11.3
Requires PHP: 7.4
Stable tag: 1.0.15
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build reusable WooCommerce specification tables, assign them to products automatically, and let shoppers compare products side by side.

== Description ==

Specifico adds a structured specification table to every WooCommerce product page, in its own Specifications tab, so shoppers can read a product's details at a glance.

Instead of re-entering the same specs for every product, you build reusable attribute groups and specification tables once, then map them to categories, tags, or individual products. Each product can inherit those values automatically or override them when it needs something different. Shoppers can even compare products side by side, with their specification tables lined up and the differences highlighted.

[youtube https://www.youtube.com/watch?v=lNAtGRf2PnA]

= Video tutorials =
The [Specifico tutorials playlist](https://www.youtube.com/playlist?list=PLZjTQOjxY6Ec) walks through the plugin one feature at a time:

* [Add Product Specs to WooCommerce](https://www.youtube.com/watch?v=lNAtGRf2PnA&list=PLZjTQOjxY6Ec): install Specifico, build groups and a specification table, and show it on a product.
* [Map Product Specs by Category](https://www.youtube.com/watch?v=viTkmjvzmho&list=PLZjTQOjxY6Ec): assign one table to a whole product category with a mapping rule.
* [Override Product Specs for One Product](https://www.youtube.com/watch?v=kzHpDCn-Ric&list=PLZjTQOjxY6Ec): change a few values on one product while it keeps following its mapped table, or give it a custom table.
* [Reorder Product Specs by Drag and Drop](https://www.youtube.com/watch?v=XSmlc_RDcms&list=PLZjTQOjxY6Ec): drag the attributes in a group, the groups in a table and your mapping rules into any order, with each product's own values kept on their rows.
* [Compare Products Side by Side](https://www.youtube.com/watch?v=v5BZBlKYE6s&list=PLZjTQOjxY6Ec): turn on comparison, use the compare tray and drawer, and build a comparison page.
* [Style Your Spec Table to Match Your Theme](https://www.youtube.com/watch?v=U7gyH3SP-EY&list=PLZjTQOjxY6Ec): pick a table style, set custom colours and spacing, and rename the Specifications tab.
* [Let AI Build Your Product Spec Tables (MCP)](https://www.youtube.com/watch?v=6DyJmRmda_s&list=PLZjTQOjxY6Ec): connect an AI agent such as Claude Code and have it create specification tables for you.

[Documentation](https://www.wpaxiom.com/docs/specifico/) | [Get Support](https://www.wpaxiom.com/contact)

= Key Features =
* A structured product specification table shown in a dedicated "Specifications" tab on the product page, keeping key product information organized and easy to scan.
* Reusable attribute groups so common specs (Dimensions, Materials, Connectivity, etc.) are defined once and reused everywhere.
* Drag to reorder the attributes in a group, the groups in a table, your mapping rules and the rows of a product's own table. Values that products saved move with their rows.
* Category, tag, and per-product mapping rules to decide which table each product uses - no manual assignment needed.
* Per-product overrides: inherit values from the mapped table, or customize values for a single product while labels stay locked to the mapping.
* Variable product support: set specification values per variation and let the table follow the variation selected by the shopper.
* Automatic variation-attribute rows for values such as size, colour, voltage, or capacity, with a Settings toggle to show or hide them.
* Show/Hide toggle for inherited fields so the table stays tidy in the product editor.
* Product comparison - shoppers add products to a compare tray and view their specification tables side by side in a slide-in drawer, with differing rows highlighted. "Add to compare" buttons can be shown on the single product page and the shop/archive loop, and a `[specifico_compare ids="1,2,3"]` shortcode or the Comparison Table block embeds a comparison anywhere.
* Customizable table styles via the Settings page, plus a customizable Specifications tab title.
* `[specifico]` shortcode to display a product's specification table anywhere - including the block editor (use `[specifico id="123"]` to target a specific product).
* Gutenberg blocks - a Specification Table block (current product or a specific table) and a Comparison Table block (pick two to four products) for the block editor.
* Theme template override - copy the bundled table template into your theme to fully control the markup.
* Developer hooks to filter the groups, labels, values, tab title, table classes, and to inject markup before/after the table.
* Schema.org structured data - specifications are added to the product's `Product` JSON-LD as `additionalProperty` entries, helping search engines understand your product specs.
* WooCommerce attributes and product data - a group row can read its value from a product attribute, the weight, dimensions, SKU or GTIN, so each product and each variation shows what you already entered in WooCommerce. "Add from WooCommerce attributes" creates the rows for you.
* Advanced Custom Fields (ACF) support - a group row can read its value from an ACF field, so each product shows the data you already keep in ACF without typing it again. The typed value stays as the fallback.
* Product feeds - every specification row is a source field in Product Feed PRO and CTX Feed, so a Google Shopping or other channel feed can take brand, model number, color or any other spec from your tables, with each variation's own values. The whole table can go to Google as product details too, one entry per row.
* WPML and Polylang support - translate labels and default values while keeping product-specific specification values with each translated product.
* AI agent tools over MCP - with the official MCP Adapter plugin, AI agents such as Claude Code can read and manage your groups, tables, mapping rules and product specifications. Off by default, and an agent can only do what its WordPress user is allowed to do. Needs WordPress 6.9 or later.
* Built for WooCommerce and compatible with HPOS (High-Performance Order Storage).

= How to Use =
After activating the plugin (WooCommerce must be active), you'll find Specifico under its own admin menu. The typical workflow:

1. **Create attribute groups** - Go to *Specifico → Groups* and add a group (for example, "Dimensions"). Add the attributes that belong to it, such as Height, Width, and Weight, and drag the handle beside a row to change its place. Under "Value from", an attribute can read a WooCommerce attribute, product data such as weight or SKU, or an ACF field when Advanced Custom Fields is active. "Add from WooCommerce attributes" adds a linked row for each attribute you pick.
2. **Build a specification table** - Go to *Specifico → Specifications* and create a table. Add one or more groups to it to assemble the full set of specs for a type of product, and drag them into the order the table should show.
3. **Map tables to products** - Go to *Specifico → Mapping* and create rules that assign a specification table to products by category, tag, or specific product ID. Products matching a rule automatically use that table. Rules are checked from the top, so drag the most specific rule up.
4. **Adjust a single product (optional)** - On the WooCommerce product edit screen, open the *Specification Settings* panel. Enable the Specifications tab, then either inherit the mapped values or switch to "Customize" to set per-product values. For a variable product, choose each variation in the per-variation section and enter only the values that differ; empty fields continue to inherit the product value.
5. **Style the table** - Go to *Specifico → Settings* to choose the table style that best matches your theme.
6. **Enable product comparison (optional)** - In *Specifico → Settings*, turn on comparison and choose where the "Add to compare" buttons appear (single product page, shop/archive loop). Shoppers can then add products to the compare tray and open a side-by-side comparison. Use the `[specifico_compare ids="1,2,3"]` shortcode or the Comparison Table block to embed a comparison on a dedicated page.

The specification table then appears automatically in the "Specifications" tab on the front-end product page.

= Configure AI agents (MCP) =
AI agents such as Claude Code can manage your groups, tables, mapping rules and product specifications. This needs WordPress 6.9 or later and is off until you turn it on.

[youtube https://www.youtube.com/watch?v=6DyJmRmda_s]

1. Install and activate the free **MCP Adapter** plugin. The *AI agents* section in *Specifico → Settings* shows its status and has a button to install or activate it.
2. In *Specifico → Settings*, turn on **Allow AI agents** and save.
3. Copy the **Server URL**. It looks like `https://example.com/wp-json/mcp/specifico`.
4. Click **Create an application password**, create one for a user who can manage Specifico, and copy it. WordPress shows it only once.
5. Encode `username:application-password` in Base64. On macOS or Linux, run `printf '%s' 'username:xxxx xxxx xxxx xxxx xxxx xxxx' | base64`. On Windows PowerShell, run `[Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes('username:xxxx xxxx xxxx xxxx xxxx xxxx'))`.
6. Add the server to your agent with the header `Authorization: Basic <the Base64 string>`. For Claude Code:

    claude mcp add --transport http --scope user specifico https://example.com/wp-json/mcp/specifico --header "Authorization: Basic BASE64_TOKEN"

Other MCP clients (Codex, Cursor, VS Code and so on) take the same server URL and header in their own config file. Start a new agent session, then ask something read-only such as "List my Specifico tables" to check the connection. A 401 error means the header is wrong, usually because the raw application password was used instead of the Base64 string. Step-by-step setup for each client is in the [AI agents documentation](https://www.wpaxiom.com/docs/specifico/ai-agents).

== Installation ==
1. Upload the plugin files to the `/wp-content/plugins/specifico` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Make sure WooCommerce is installed and activated for the plugin to work.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =
Yes, Specifico is designed exclusively for WooCommerce product pages.

= Can I customize the specifications table? =
Yes, you can customize the look and content of the product specification table via plugin settings and templates, so the product information matches your store's design.

= Can I display the specification table somewhere other than the Specifications tab? =
Yes. Use the `[specifico]` shortcode to render the current product's table anywhere a shortcode is supported, including the block editor. To target a specific product, pass its ID: `[specifico id="123"]`.

= Can I change the specification table markup? =
Yes. Copy the bundled `templates/specification-table.php` into your theme at `yourtheme/specifico/specification-table.php` and edit it there. Your override is used automatically and survives plugin updates. It works with both classic and block themes.

= Are there developer hooks? =
Yes. Specifico provides filters and actions to customize the table programmatically, including `specifico_table_groups`, `specifico_tab_title`, `specifico_show_table`, `specifico_table_classes`, `specifico_row_label`, `specifico_row_value`, and the `specifico_before_table` / `specifico_after_table` actions. The `specifico_ai_agents_enabled` filter forces the AI agents setting on or off. The `specifico_source_types` and `specifico_source_value` filters add value sources beyond WooCommerce and ACF.

To read a product's specifications in your own code, call `specifico_get_specs( $product_id )`. It returns the rows the product page shows (group, label, value and a field key), and accepts a variation ID for that variation's values. Pass `[ 'format' => 'map' ]` for a simple label => value array. The `specifico_specs` filter changes what it returns, and `specifico_feed_fields` changes the fields offered to product feed plugins.

= Does Specifico add structured data for search engines? =
Yes. When a product's Specifications are enabled, Specifico adds each specification to the product's existing `Product` structured data (JSON-LD) as `additionalProperty` entries. It enriches WooCommerce's structured data rather than emitting a separate block, so there is only one Product entity per page. Developers can adjust or disable it with the `specifico_structured_data` filter.

For example, a product's specifications are added to the `Product` JSON-LD like this:

    <script type="application/ld+json">
    {
      "@context": "https://schema.org/",
      "@type": "Product",
      "name": "Example Laptop",
      "additionalProperty": [
        { "@type": "PropertyValue", "name": "RAM", "value": "16 GB" },
        { "@type": "PropertyValue", "name": "Internal Storage", "value": "256 GB" },
        { "@type": "PropertyValue", "name": "Expandable", "value": "Up to 1 TB" },
        { "@type": "PropertyValue", "name": "GPU", "value": "Integrated" }
      ]
    }
    </script>

You can verify the output with Google's Rich Results Test or the Schema Markup Validator.

= Can Specifico read WooCommerce product attributes? =
Yes. Open a group in *Specifico → Groups* and click "Add from WooCommerce attributes" to add a row for each global attribute you pick, or choose one under "Value from" on an existing row. The same menu has weight, dimensions, length, width, height, SKU and GTIN (WooCommerce 9.1 or later). For an attribute you typed on the product itself, choose "Custom attribute" and enter its name.

Each product shows its own values, and on a variable product each variation shows its own color, weight or SKU without typing. A value entered in Specifico, on the product or on the variation, still wins. The value typed on the row is used when a product has none. On a simple product, a linked row with no value at all is left out of the table.

= Can Specifico read values from Advanced Custom Fields? =
Yes. With ACF or ACF Pro active, open a group in *Specifico → Groups* and choose an ACF field under "Value from" on any row. Each product that inherits the table then shows its own value for that field. The value typed on the row is used when a product's field is empty, and a value entered on the product itself still wins. Text, text area, number, range, email, URL, select, radio, button group, checkbox and true/false fields are supported. When you copy a table into a product with "Customize for this product", rows linked to an ACF field keep reading it until you type a value on the product.

= Can I send specifications to Google Shopping or other product feeds? =
Yes, through Product Feed PRO (by AdTribes) or CTX Feed (by WebAppick), both free on WordPress.org. In either plugin's field mapping, open the source list and pick a row from the "Specifico" group, for example Brand for the brand attribute or Model Number for MPN. Each product gets the value its Specifications tab shows, and each variation gets its own. Products whose specifications are switched off get no value. CTX Feed needs version 8.0.27 or later.

Fields are named after the row labels in *Specifico → Groups*, so rows with the same label in different groups share one field. If you rename a row, pick it again in the feed's field mapping.

= Can the whole specification table go into a Google Shopping feed? =
Yes. Google's Product detail attribute is made for spec tables. In Product Feed PRO, map Product detail to "All specifications (product detail)" from the Specifico group. In CTX Feed, add the Attribute Value (Product Detail) attribute and pick the same field. The feed then gets one product detail per row, with the group title as the section and the row label as the name, in XML and in CSV. Products without specifications get none. Google allows up to 1,000 product details per item, 140 characters for a section or name and 1,000 for a value; longer text is cut to fit. "All specifications (text)" is the same table as one line of text ("Brand: Aurora; Weight: 1.2 kg"), for a description or a custom field.

= Can I link straight to the specifications? =
Yes. Add `#specifications` to a product's URL, for example in a "See full specs" link in the short description. The page opens with the Specifications tab selected and scrolls to it. On a page where the table comes from the `[specifico]` shortcode or a block, the link scrolls to the first table.

= Can I change the order of attributes, groups or mapping rules? =
Yes. Every list you build has a drag handle on each row: the attributes in a group, the groups in a table, the mapping rules, and the groups and rows of a product's own table. Drag a row, or focus its handle and press the up or down arrow key, then save. Values that products entered for a row move with it.

= Does Specifico work with WPML or Polylang? =
Yes. Specification tables and attribute groups are shared across languages, and their labels and default values are translated as strings: open WPML String Translation or Polylang's Languages > Translations screen and filter by "Specifico". Per-product values are translated with the product itself, and translated products keep the table their mapping rule assigns.

= Can AI agents manage my specifications? =
Yes, on WordPress 6.9 or later. Install the official MCP Adapter plugin, then turn on "Allow AI agents" in *Specifico → Settings* and save. Add the server URL shown there to your AI agent (Claude Code, for example) as an MCP server, and sign the agent in with an application password for a user who can manage Specifico. See "Configure AI agents (MCP)" in the description for the exact steps.

The agent can then find products by name, SKU, category or tag, list, create, update and delete groups and tables, add, remove and reorder mapping rules, set specification values for one product or up to 50 at once (including per-variation values), and import or export Specifico data. Every change accepts a dry run that returns the planned change without saving it. Agents get the same permissions as the user they sign in as. While the setting is off, Specifico registers no agent tools at all.

= Is Specifico compatible with the latest version of WooCommerce? =
Yes. Specifico is tested with WooCommerce 11.3 and needs WooCommerce 6.3 or later.

== Screenshots ==
1. Specification Tables list - create, edit and manage your specification tables with the redesigned table interface.
2. Specification Table add/edit panel - add or edit a specification table, pick its groups and arrange your attributes.
3. Groups list - manage your reusable attribute groups with the updated UI.
4. Add/Edit Group - create an attribute group and define its attributes (name, value, type and default value).
5. Mapping page - create mapping rules to assign specification tables to products by category, tag or product ID.
6. Export data - download all specification tables, groups, mapping rules and settings as a JSON file.
7. Import data - upload a Specifico export or a compatible JSON file to restore specifications on any site.
8. Settings page - configure the table style, tab title and the "Additional information" tab behaviour.
9. Product editor - Specification Settings metabox showing the inherit mode with per-product value overrides.
10. Product editor - Customize mode with full per-product specification values and show/hide toggles.
11. Front-end specification table - the rendered Specifications tab on a WooCommerce product page.

== Source Code ==

Specifico's admin interface is built with React and compiled with webpack via @wordpress/scripts. The minified bundles shipped in `build/` and `assets/dist/` are generated from the human-readable source code in `src/` (React) and `assets/src/` (SCSS/JS). The complete, unminified source is publicly available at:

https://github.com/wpaxiom/specifico

To build the plugin from source:

1. `composer install` - install PHP dependencies.
2. `npm install` - install the JavaScript build dependencies.
3. `npm run build` - compile `src/` and `assets/src/` into `build/` and `assets/dist/`.

== Changelog ==

= 1.0.15 =
* New: Rows can read WooCommerce data. Under "Value from" in Specifico → Groups, pick a global attribute, weight, dimensions, length, width, height, SKU or GTIN, and every product shows its own value. GTIN needs WooCommerce 9.1 or later.
* New: "Add from WooCommerce attributes" in the group editor adds a linked row for every attribute you tick.
* New: Custom attributes, the ones typed on a single product, can be linked by name.
* New: On variable products, a linked row follows the selected variation: its own color, weight, dimensions or SKU, with nothing to type. A value typed in Specifico for the product or the variation still wins.
* Change: A linked row with no value and no fallback is left out of the table on simple products, instead of showing an empty cell. This also applies to rows linked to ACF fields.
* Change: A variation attribute that has its own linked row is no longer repeated in the automatic "Variation attributes" group.
* Fix: On variable products with a default selection, the table now starts on that variation when the product uses global attributes. Before, it showed the product's values until the page script ran.
* Fix: Clearing a linked row in the product editor makes it follow its ACF field again, instead of showing an empty value.
* Fix: JSON import keeps the ACF links in a product's custom table.
* Fix: Structured data shows characters such as "&" and "×" as text instead of HTML codes.
* Improve: When you change a global attribute's slug, rows linked to it follow.
* Dev: New `wc_attr` and `wc_field` types for the `specifico_source_types` and `specifico_source_value` filters.

= 1.0.14 =
* New: Drag to reorder. The attributes in a group, the groups in a table, the mapping rules, and the groups and rows of a product's own table each have a handle: drag it, or focus it and press the up or down arrow key.
* New: Values that products saved for a row or group move with it when you reorder. They used to be stored by position, so they stayed behind on the wrong label.
* Fix: Removing an attribute from a group, or a group from a table, no longer shifts the values products saved for the rows after it.
* Improve: Saving a group or table keeps the editor open and shows a confirmation. Mapping, Settings and Export confirm their saves too, and a failed save shows an error instead of failing silently.
* Improve: Deleting a group or table, one at a time or in bulk, asks first and then says how many were deleted.
* Improve: A mapping rule with many values stays on one line: the first two values, then a count such as "+3" that names the rest when you point at it. Selected values are ticked in the list, and clicking one removes it.
* Improve: Closing a group or table editor, or leaving Mapping or Settings, with unsaved changes asks before discarding them.
* Fix: The group and table editors, Mapping and Settings no longer show an empty form while their data loads, and Save stays off until it has loaded. If loading fails, nothing can be saved over your data, and the product's Specification Settings box no longer turns specifications off on Update.
* Dev: The AI agent tool `update-group` accepts `row_order` to reorder a group's rows.

= 1.0.13 =
* New: Product feed support for Product Feed PRO and CTX Feed. Every specification row appears as a source field under a "Specifico" group in their field mapping, so you can send Brand, Model Number, Color or any other spec to Google Shopping and other channels. Each product and each variation gets the value its Specifications tab shows. CTX Feed needs version 8.0.27 or later.
* New: The whole specification table as Google product details. Map "All specifications (product detail)" to Product detail and the feed gets one product detail per row (group title as section, row label as name), in XML and CSV. Product Feed PRO needs version 13.5.8 or later for this. "All specifications (text)" gives the table as one line of text.
* New: `specifico_get_specs()` returns a product's specifications (or a variation's) as rows or as a label => value map, for themes and other plugins.
* New: ACF values in custom tables. When you copy a table into a product with "Customize for this product", rows linked to an ACF field keep reading that field. A value typed on the product still wins, and the table's typed value is used when the field is empty. Custom tables saved before 1.0.13 are unchanged.
* New: A link ending in `#specifications` (or WooCommerce's own `#tab-specification`) opens the Specifications tab and scrolls to it. Where the table comes from the shortcode or a block, it scrolls to the first table.
* Dev: New `specifico_specs`, `specifico_feed_fields` and `specifico_feed_product_details` filters.
* Tested with WordPress 7.2 and WooCommerce 11.3.

= 1.0.12 =
* New: Advanced Custom Fields (ACF) support. A group row can take its value from an ACF field: open the group in Specifico → Groups and pick the field under "Value from". Every product that inherits the table then shows its own value for that field, with nothing copied or typed twice.
* New: The value typed on the row stays as the fallback for products whose ACF field is empty.
* New: Supported ACF field types are text, text area, number and range (with their prepend and append text), email, URL, select, radio, button group, checkbox and true/false. Works with ACF and ACF Pro.
* New: Rows that read an ACF field carry an ACF badge in the product editor. A value entered on the product or on a variation still wins over the field.
* New: ACF values show everywhere the table does: the Specifications tab, the `[specifico]` shortcode, product comparison and structured data.
* Improve: JSON export and import, and the AI agent tools, keep a row's ACF link.
* New: Import from Product Specifications & Comparison for WooCommerce 2.0 and later. The export file its 2.x versions write is detected like the older format: each specification set becomes a table, and each product keeps its own values, shown the way that plugin shows them.
* New: "Specifications tab" setting (on by default). Switch it off when a Specification Table block in the Single Product template shows the table, so it doesn't appear twice.
* Fix: The Specification Table and Comparison Table blocks ignored Wide and Full width on the storefront and always sat at the theme's content width. Alignment and the block's class names now reach the page.
* Fix: The Specification Table block (Current Product) and the `[specifico]` shortcode now respect a product's "Enable specifications" switch, like the tab does.
* Fix: In the Single Product template, the Specification Table block no longer asks you to pick a table. Current Product works there.
* Fix: The Specification Table block now loads the same template as the Specifications tab and the `[specifico]` shortcode, so a theme copy at `yourtheme/specifico/specification-table.php` changes the block too.
* Fix: In the product editor, the per-variation fields showed the table's shared defaults as placeholders. In "Inherit from mapping" mode they now show the product's own values, which is what an empty variation field falls back to.
* Fix: On variable products with custom (non-global) attributes, the table didn't start on the default variation's values. It now does, as it already did for global attributes.
* Fix: The per-variation placeholders were dark enough to read as typed values. They are lighter now.
* New: A "Default" table style: hairline rows, shaded group headings and lighter labels, with colors taken from your theme's text color so it also works on dark themes.
* Fix: Until Specifico → Settings was saved once, specification tables had no style and no group headings, so a new store (or one that had only imported data from another plugin) showed a plain list of rows. Such stores now get the Default style with group headings on, and the Settings screen shows those values.
* Dev: New `specifico_source_types` and `specifico_source_value` filters for adding other value sources.

= 1.0.11 =
* Fix: In "Inherit from mapping" mode, updating a product saved every row of its table, so later changes to the mapped table or its groups no longer reached that product. Now only the values you change are saved, and every other row keeps following the table.
* Fix: A product saved with an earlier version stores every row. Updating it once drops the rows that still match the table. Rows that no longer match are kept as product values.
* Fix: The attribute column headings in the group editor now read Attribute Name, Attribute Value and Type, matching the fields below them.
* Docs: Added the video tutorials to the plugin description.

= 1.0.10 =
* New: AI agent tools. Specifico registers 21 tools through the WordPress Abilities API (WordPress 6.9+), and the official MCP Adapter plugin serves them to MCP clients such as Claude Code. Agents can find products by name, SKU, category or tag, read, create, update and delete groups and tables, add, remove and reorder mapping rules, set specification values for one product or up to 50 at once (including per-variation values), and import or export Specifico data.
* New: Every agent write accepts a dry run that returns the planned change without saving it. Delete tools are marked destructive so MCP clients ask before running them.
* New: "AI agents" section in Settings, off by default. When it is on, it shows whether the MCP Adapter is installed and active (with a button to install or activate it), the server URL to copy into your agent, and a link for creating an application password.
* Dev: New `specifico_ai_agents_enabled` filter to force the AI agents setting on or off.
* Tweak: Tested with WooCommerce 11.3.

= 1.0.9 =
* New: WPML and Polylang support. Group labels, attribute names, and default values are translatable as strings in the "Specifico" group, and the Specifications tab title is translatable too.
* New: Product specifications translate with the product. Per-product values and custom tables can be different in every language.
* Fix: Translated products now show their mapped specification table. Before, category, tag, and product mapping rules only matched products in the language they were set up in.
* Fix: Per-variation values carry over to a translated product's variations until the translation saves its own values.

= 1.0.8 =
* New: Variable product support - set specification values per variation in the product editor, and the table follows whichever variation a shopper picks.
* New: Attribute rows - a variable product's variation attributes (size, colour, voltage, and so on) appear as their own group and update as the shopper changes options. Show or hide them from Settings.
* New: Variation editing shortcuts - reset one variation to inherited product values or copy its overrides to every variation.
* Improve: Variation overrides use stable row identifiers, so reorganizing a specification table does not attach saved values to the wrong row.
* Improve: Export and import include per-variation values and match variations by their attribute combination instead of site-specific IDs.
* Improve: Structured data stays honest - attribute rows and any value that differs between variations are left out of the product's JSON-LD, so the schema only states facts that hold for every variation.
* Compatibility: Tested with WooCommerce 11.2.

= 1.0.7 =
* New: Comparison Table block - pick two to four products in the block editor and compare them side by side on any page, straight from the products search.
* New: Comparison Table block preview - the editor shows the live table exactly as shoppers see it, reusing the same renderer as the shortcode and drawer.

= 1.0.6 =
* New: Specification Table Gutenberg block - place any saved table or the current product's table on any post or page straight from the block editor, with a source selector for current-product or a specific table.
* Improve: Full uninstall cleanup - deactivating still keeps all your data, but uninstalling the plugin now deletes its options, transients, specification tables and groups, and per-product specification data from the database.

= 1.0.5 =
* New: Product comparison - shoppers can add products to a compare tray and view their specification tables side by side, with differing rows highlighted. Compared specs reuse the same mapping resolution as the Specifications tab, so they always match.
* New: "Add to compare" buttons on the single product page and the shop/archive loop, plus a slide-in comparison drawer. Both surfaces can be enabled or disabled from Settings.
* New: `[specifico_compare ids="1,2,3"]` shortcode and block to embed a comparison table on any page.
* New: Custom appearance controls in Settings - pick a "Custom" style for the specification table and the compare button, then set per-property values (padding, radius, colours, borders) that are emitted as CSS custom properties. Unset values fall back to sensible defaults.
* Improve: Full localization support - all remaining strings are translatable and the `specifico.pot` template is regenerated on build.

= 1.0.4 =
* New: Redesigned admin UI across all screens - cleaner layout, refined typography, updated colour palette, consistent field heights, and improved spacing for a modern editing experience.
* New: Export - download all your specification tables, groups, mapping rules and settings (and, optionally, per-product specification data) as a JSON file for backup or moving to another site.
* New: Import - upload a Specifico export to restore it on any site. The importer matches tables, groups and products by slug, so re-importing is safe and never duplicates.
* New: Import from other specification plugins - upload a compatible JSON export and Specifico detects the format automatically and imports its tables, groups and per-product specifications.

= 1.0.3 =
* New: Schema.org structured data - a product's specifications are added to its `Product` JSON-LD as `additionalProperty` entries, enriching WooCommerce's existing structured data (no duplicate Product entity). Output reflects the visible Specifications tab and can be filtered or disabled via the new `specifico_structured_data` filter.

= 1.0.2 =
* New: Theme template override support - copy `templates/specification-table.php` into your theme (`yourtheme/specifico/`) to fully customize the specification table markup.
* New: Developer hooks for the specification table - `specifico_table_groups`, `specifico_tab_title`, `specifico_show_table`, `specifico_table_classes`, `specifico_row_label`, `specifico_row_value`, and `specifico_before_table`/`specifico_after_table`.
* New: `[specifico]` shortcode to display a product's specification table anywhere, including the block editor (use `[specifico id="123"]` for a specific product).
* New: Setting to customize the Specifications tab title.
* New: Setting to keep, always remove, or remove-only-when-specs-exist for WooCommerce's default "Additional information" tab.
* New: Documentation link on the Plugins screen.
* Fix: Mapping screen no longer locks the Values field - existing mappings are editable, and changing the Type refreshes the available values.
* Improve: Consistent field and button heights, dashed section separators, and focus styles across all admin screens.
* Improve: Expanded readme with a feature overview and a step-by-step usage guide.

= 1.0.1 =
* New: Per-product value overrides in "Inherit from mapping" mode - labels stay locked to the mapping while values are editable for each product.
* New: Show/Hide toggle for inherited fields in the product metabox so the table stays collapsed by default.
* New: "Start over" link in Customize mode to swap between starting blank or copying an existing table after a choice has been made.
* Improve: Replaced the Add/Edit Specification modal with an inline panel matching the Groups screen for a consistent admin experience.
* Improve: Cancel button on Add/Edit forms; Save is disabled until the title is filled.
* Improve: Row action menu now has pencil/trash icons, closes on outside click, and auto-closes after picking an action.
* Improve: Themed MultiSelect chips, dropdown options, and focus states to match the plugin palette; dropped the redundant clear-all X (per-chip X kept).
* Improve: Pagination simplified to "1-10 of N" with chevron prev/next controls.
* Improve: Mapping page rows now have placeholder hints, larger fields, and a properly sized delete button.
* Improve: Semibold table headers and dashed separators between Add/Edit form sections.
* Fix: Plugin styles no longer leak into the WordPress dashboard - buttons no longer briefly show an unexpected border on first load of unrelated admin pages.
* Fix: Add/Edit form fields no longer carry the previously edited title when switching from Edit to Add.
* Fix: Row action dropdown now closes after clicking Edit (no more lingering menu behind the form).
* Fix: Dashed row separators on Mapping and Add Group screens render correctly.
* Fix: Toggle switch knob now visually slides when toggled.
* Dev: Upgraded @wordpress/scripts to v32.2 (clears 36 of 55 dependency alerts including the critical), dropped the unused `tailwind` and `react-modal` packages, scoped Tailwind utilities to a `.specifico-app` wrapper, and added `npm run make-zip` for release packaging

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.15 =
Specification rows can read WooCommerce attributes, weight, dimensions, SKU and GTIN, with each variation's own values. Linked rows with no value are now hidden on simple products.

= 1.0.14 =
Drag to reorder attributes, groups and mapping rules, with product values kept on their rows, plus safer saving and deleting in the admin. Recommended for all users.

= 1.0.13 =
Adds Product Feed PRO and CTX Feed support: send any specification row, or the whole table as Google product details, to Google Shopping and other product feeds.

= 1.0.12 =
Adds Advanced Custom Fields support: specification rows can read their values from each product's ACF fields.

= 1.0.11 =
Fixes products in Inherit mode no longer following changes to their mapped table after the first update. Recommended for all users.

= 1.0.10 =
Adds optional AI agent tools (MCP) for managing specification tables, off by default. Tested with WooCommerce 11.3.

= 1.0.9 =
Adds WPML and Polylang support, and fixes specification tables not showing on translated products. Recommended for multilingual stores.

= 1.0.8 =
Adds variable product support, per-variation specification values, variation attribute rows, and a tutorial playlist. Tested with WooCommerce 11.2 and recommended for all users.

= 1.0.7 =
Adds the Comparison Table block for the block editor. Recommended for all users.

= 1.0.6 =
Adds the Specification Table block for the block editor, plus full uninstall cleanup. Recommended for all users.

= 1.0.5 =
Adds side-by-side product comparison, custom table and compare-button styling, and full localization support. Recommended for all users.

= 1.0.4 =
Redesigned admin UI plus new Export/Import tools, including importing from other specification plugins. Recommended for all users.

= 1.0.3 =
Adds Schema.org structured data for product specifications to improve search engine understanding.

= 1.0.2 =
Adds theme template overrides, developer hooks, the [specifico] shortcode, and a customizable tab title, plus mapping and admin fixes.

= 1.0.1 =
Per-product value overrides, show/hide toggles, and numerous admin UI fixes and improvements.

== License ==
This plugin is licensed under the GPLv2 or later.

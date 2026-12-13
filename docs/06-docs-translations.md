# Translations and reader language

Every page is written in English first; that is the page itself. You can then add translations of the page in other languages. Readers choose a language from the language menu, and the whole docs site follows their choice wherever a translation exists.

## Translating a page

Translations are added in the page editor. Save the page at least once first: a new, unsaved page shows "Save the page, then add translations from here."

1. Open the page in the editor. The **Language** panel at the top of the sidebar shows the language you are editing, with English marked as the default.
2. Click **Add language** and choose a language. You can search the list by the language's own name or its English name.
3. The new translation opens, pre-filled with the English title and empty content. Write the translated title and content in the editor.
4. In the **Translation summary & SEO** section, optionally fill in the translated **Excerpt**, **Meta title** and **Meta description**.
5. Click **Save Draft** or **Publish page** / **Update**. Both buttons save the translation. Neither changes the page's status.

Switch between languages with the language selector in the **Language** panel. To delete a translation, select it and click **Remove**, then confirm.

While you edit a translation, the sidebar shows only the translation's own fields. Status, permalink, featured image, organisation and SEO settings belong to the English page and are shared by every language.

> **Note:** A translation has no status of its own. As soon as you add a language to a published page, readers who choose that language see the translation, even before you have written its content. Write the translation before adding it to a busy page, or add it while the page is still a draft.

### Available languages

The **Add language** list offers 41 languages besides English, including Spanish, French, German, Portuguese, Arabic, Hindi, Bengali, Tamil, Telugu, Malayalam, Kannada, Marathi, Gujarati, Chinese, Japanese and Korean. Readers see each language under its own name, for example "മലയാളം" for Malayalam. Admin screens show both names.

An imported archive can also carry translations under other well-formed language codes, such as `pt-br`. Readers can select those too.

## Translating a collection

Open a collection under **Magna Docs** → **Collections** and expand the **Translations** section. Click **Add translation**, choose the **Language**, and enter the translated **Name** and an optional **Description**. Each language can be added once per collection.

The translated name is the sidebar heading shown to readers of that language. Without one, the English title is shown.

## How readers choose a language

The language menu in the header appears on any page that has at least one translation. It lists the languages that page is available in.

- Choosing a language loads the page with `?lang={code}` added to the address, for example `/docs/installation?lang=ml`.
- The choice is remembered in a `docs_lang` cookie for one year, so plain links to other pages keep the reader's language.
- `?lang=en` switches back to English and is remembered the same way.

When a reader opens a page that is not available in their chosen language, the page is shown in English. Their choice is kept for the pages that are translated.

## What follows the reader's language

When a page is shown in a translated language:

- the title, content and excerpt come from the translation. A translation with no excerpt shows no excerpt; it never falls back to the English one;
- the meta title and meta description come from the translation. Without a translated meta description, the translated excerpt is used, then the start of the translated content;
- sidebar titles, breadcrumbs and Previous / Next titles use each page's and collection's translation where one exists, and English otherwise;
- search results are matched and titled in the reader's language (see [Search](/docs/docs-search));
- the site's own labels, such as "On this page" and "Last updated", are shown in that language where the plugin ships them. Labels ship for Hindi, Bengali, Gujarati, Kannada, Malayalam, Marathi, Tamil and Telugu; other languages show English labels.

## Search engines

A translated page gets its own canonical address with `?lang={code}`. Pages with translations also list every language version with `<link rel="alternate" hreflang="...">` tags plus an `x-default` entry pointing at the English page, and set `og:locale` and `og:locale:alternate` tags.

Because the language depends on a cookie, docs pages are sent with a `Vary: Cookie` header so that a cache or CDN in front of your site does not serve one reader's language to another.

## Translations elsewhere

- **Delivery API:** the API returns English content and titles only. See [Delivery API](/docs/docs-delivery-api).
- **Sitemap:** lists English page addresses only. See [Sitemap and SEO](/docs/docs-sitemap).
- **Import and export:** page and collection translations are included in export archives and restored on import. See [Import and export](/docs/docs-import-export).

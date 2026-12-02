# Page sections reference

Generated from `app/Support/SectionCatalog.php` by `php artisan content:sections-reference`. Do not edit by hand; change the catalogue and run the command again.

Edit content in **Admin → Content → Pages**. Every section has normal form fields. For bulk work, open **Advanced: JSON** on a section, or use **Import / export** at the top of the page to move all sections at once.

Rules for JSON:

- Text goes in double quotes. Bangla goes in the same field name with `_bn` at the end, e.g. `title_bn`. Leave Bangla out to show English.
- Links start with `/` for pages on this site, or `https://` for other sites.
- Images are paths: either an uploaded file (`pages/photo.webp`) or a bundled image (`/images/lookbook/hero.webp`). Upload new images through the form.
- A field that is not listed for a section is rejected, so typos are caught before saving.

## Which sections each page accepts

| Page | Address | Sections |
| --- | --- | --- |
| home | / | `hero`, `lookbook` |
| about | /about | `manifesto`, `block_edit`, `block_craft`, `cta`, `text`, `image_text`, `banner`, `faq_list`, `call_to_action` |
| faq | /faq | `items` |
| contact | /contact | `intro`, `text`, `image_text`, `banner`, `faq_list`, `call_to_action` |
| wholesale | /wholesale | `intro`, `text`, `image_text`, `banner`, `faq_list`, `call_to_action` |
| size-guide | /size-guide | `intro` |
| policy-delivery-returns, policy-privacy, policy-terms | /policies/… | `body` |
| Any new page | /pages/{slug} | `text`, `image_text`, `banner`, `faq_list`, `call_to_action` |

Page sections (hero, manifesto, intro, …) appear once per page. Blocks (text, image_text, banner, faq_list, call_to_action) can be added as many times as you like and show below the page's own content, in the order you drag them.

## `hero` — Home · Hero

The large first screen of the home page: image, brand line, title, subtitle and one button.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `eyebrow` | text | `eyebrow_bn` | Small heading above the title |
| `title` | text | `title_bn` | Title |
| `subtitle` | textarea | `subtitle_bn` | Subtitle |
| `cta_label` | text | `cta_label_bn` | Button text |
| `cta_url` | link | — | Button link. A page on this site such as /contact, or a full https:// address. |
| `image` | image | — | Hero image. Landscape, at least 2000 px wide. Shown behind the text. |

Example:

```json
{
    "eyebrow": "Women's fashion · Designed in Bangladesh",
    "eyebrow_bn": "উইমেনস ফ্যাশন · বাংলাদেশে ডিজাইন",
    "title": "LATAFA",
    "subtitle": "Elegant ethnic and festive wear.",
    "subtitle_bn": "এলিগ্যান্ট এথনিক ও ফেস্টিভ ওয়্যার।",
    "cta_label": "Explore the Edit",
    "cta_label_bn": "এডিট দেখুন",
    "cta_url": "/collections/festive-edit",
    "image": "/images/lookbook/hero.webp"
}
```

## `lookbook` — Home · Featured pieces heading

The heading above the featured products grid on the home page.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `title` | text | `title_bn` | Title |

Example:

```json
{
    "title": "Featured pieces",
    "title_bn": "নির্বাচিত পিস"
}
```

## `manifesto` — About · Opening statement

The first block of the About page.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `eyebrow` | text | `eyebrow_bn` | Small heading above the title |
| `title` | text | `title_bn` | Title |
| `body` | textarea | `body_bn` | Text |

Example:

```json
{
    "eyebrow": "Who we are",
    "title": "Distinct design, honest fabric, fair price.",
    "body": "Latafa is a women's fashion brand."
}
```

## `block_edit` — About · Design block (image left)

Image with text about design, second block of the About page.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `eyebrow` | text | `eyebrow_bn` | Small heading above the title |
| `title` | text | `title_bn` | Title |
| `body` | textarea | `body_bn` | Text |
| `image` | image | — | Image. Portrait, at least 1200 px tall. WebP or JPG. |

Example:

```json
{
    "eyebrow": "The Edit",
    "title": "Designed for Bangladesh",
    "body": "From breathable lawn to festive chiffon.",
    "image": "/images/lookbook/chiffon-luxe.webp"
}
```

## `block_craft` — About · Craft block (image right)

Image with text about fabric and finishing, third block of the About page.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `eyebrow` | text | `eyebrow_bn` | Small heading above the title |
| `title` | text | `title_bn` | Title |
| `body` | textarea | `body_bn` | Text |
| `image` | image | — | Image. Portrait, at least 1200 px tall. WebP or JPG. |

Example:

```json
{
    "eyebrow": "Craftsmanship & Fabric",
    "title": "Verified before it leaves us",
    "body": "Colour, stitch and finish checked before dispatch.",
    "image": "/images/lookbook/lookbook-1.webp"
}
```

## `cta` — About · Closing call to action

The last block of the About page with one button.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `title` | text | `title_bn` | Title |
| `body` | textarea | `body_bn` | Text |
| `cta_label` | text | `cta_label_bn` | Button text |
| `cta_url` | link | — | Button link. A page on this site such as /contact, or a full https:// address. |

Example:

```json
{
    "title": "An atelier you can message",
    "body": "Want a fabric video before you buy?",
    "cta_label": "Meet Concierge",
    "cta_url": "/contact"
}
```

## `items` — FAQ · Questions

Every question and answer on the FAQ page, in order. Also used for Google FAQ results.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `items` | list of rows | — | Questions |
| `items[].q` | text | `q_bn` | Question |
| `items[].a` | textarea | `a_bn` | Answer |

Example:

```json
{
    "items": [
        {
            "q": "Do you offer COD?",
            "q_bn": "ক্যাশ অন ডেলিভারি আছে?",
            "a": "Yes, across Bangladesh.",
            "a_bn": "হ্যাঁ, সারা বাংলাদেশে।"
        }
    ]
}
```

## `intro` — Page introduction

The heading and short text at the top of Contact, Wholesale or Size guide.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `eyebrow` | text | `eyebrow_bn` | Small heading above the title |
| `title` | text | `title_bn` | Title |
| `body` | textarea | `body_bn` | Text |

Example:

```json
{
    "eyebrow": "Client care",
    "title": "Ask before you buy, and after.",
    "body": "We reply within one business day."
}
```

## `body` — Policy · Clauses

The numbered clauses of a policy page. Each clause gets its own link anchor.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `sections` | list of rows | — | Clauses |
| `sections[].id` | text | — | Anchor (optional). Short id for links, e.g. returns |
| `sections[].heading` | text | `heading_bn` | Heading |
| `sections[].body` | textarea | `body_bn` | Text |

Example:

```json
{
    "sections": [
        {
            "id": "returns",
            "heading": "Returns",
            "heading_bn": "রিটার্ন",
            "body": "Returns within 7 days if unused with tags."
        }
    ]
}
```

## `text` — Block · Text

A heading with a paragraph, centred.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `eyebrow` | text | `eyebrow_bn` | Small heading above the title |
| `title` | text | `title_bn` | Title |
| `body` | textarea | `body_bn` | Text |

Example:

```json
{
    "eyebrow": "Our promise",
    "title": "Made to last",
    "body": "Every piece is checked by hand."
}
```

## `image_text` — Block · Image with text

An image beside a heading, text and optional button.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `eyebrow` | text | `eyebrow_bn` | Small heading above the title |
| `title` | text | `title_bn` | Title |
| `body` | textarea | `body_bn` | Text |
| `image` | image | — | Image. Portrait, at least 1200 px tall. WebP or JPG. |
| `image_side` | one of: `left`, `right` | — | Image side |
| `cta_label` | text | `cta_label_bn` | Button text |
| `cta_url` | link | — | Button link. A page on this site such as /contact, or a full https:// address. |

Example:

```json
{
    "title": "Fabric you can feel",
    "body": "Ask for a drape video on WhatsApp.",
    "image": "/images/lookbook/lookbook-1.webp",
    "image_side": "left",
    "cta_label": "Message us",
    "cta_url": "/contact"
}
```

## `banner` — Block · Banner

A full-width image with a title and optional button on top.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `title` | text | `title_bn` | Title |
| `subtitle` | text | `subtitle_bn` | Subtitle |
| `image` | image | — | Image. Portrait, at least 1200 px tall. WebP or JPG. |
| `cta_label` | text | `cta_label_bn` | Button text |
| `cta_url` | link | — | Button link. A page on this site such as /contact, or a full https:// address. |

Example:

```json
{
    "title": "The Festive Edit",
    "subtitle": "New pieces for Eid",
    "image": "/images/lookbook/festive-edit.webp",
    "cta_label": "Shop now",
    "cta_url": "/collections/festive-edit"
}
```

## `faq_list` — Block · Questions

A short list of questions and answers.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `title` | text | `title_bn` | Title |
| `items` | list of rows | — | Questions |
| `items[].q` | text | `q_bn` | Question |
| `items[].a` | textarea | `a_bn` | Answer |

Example:

```json
{
    "title": "Wholesale questions",
    "items": [
        {
            "q": "What is the minimum order?",
            "a": "20 pieces per design."
        }
    ]
}
```

## `call_to_action` — Block · Call to action

A highlighted box with a title, text and one button.

| Field | Kind | Bangla | What it changes |
| --- | --- | --- | --- |
| `title` | text | `title_bn` | Title |
| `body` | textarea | `body_bn` | Text |
| `cta_label` | text | `cta_label_bn` | Button text |
| `cta_url` | link | — | Button link. A page on this site such as /contact, or a full https:// address. |

Example:

```json
{
    "title": "Need help choosing?",
    "body": "Our concierge replies within hours.",
    "cta_label": "Contact us",
    "cta_url": "/contact"
}
```

## Import file format

```json
{
    "page": "about",
    "sections": [
        {
            "type": "manifesto",
            "is_visible": true,
            "content": {
                "eyebrow": "Who we are",
                "title": "Distinct design, honest fabric, fair price.",
                "body": "Latafa is a women's fashion brand."
            }
        },
        {
            "type": "call_to_action",
            "is_visible": true,
            "content": {
                "title": "Need help choosing?",
                "body": "Our concierge replies within hours.",
                "cta_label": "Contact us",
                "cta_url": "/contact"
            }
        }
    ]
}
```

"Add and update" keeps sections that are not in the file. "Replace" leaves the page with exactly the sections in the file. If any section fails the check, nothing is saved.

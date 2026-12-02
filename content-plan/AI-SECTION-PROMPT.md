# Prompt for writing page sections with an AI

Use this when you want an AI (ChatGPT, Claude, Gemini) to write page content that you then paste into the admin.

## How to use it

1. Open `content-plan/SECTIONS-REFERENCE.md` and copy the part for the page you want, or the whole file.
2. Copy the prompt below into the AI. Replace the parts in `[square brackets]`.
3. Paste the reference after the prompt.
4. Copy the JSON the AI gives back.
5. In **Admin → Content → Pages → (your page)**, either:
   - For one section: open the section, expand **Advanced: JSON**, paste, press **Validate**, then **Apply JSON**, then **Save**.
   - For the whole page: press **Import / export → Import sections (JSON)**, paste, choose "Add and update" or "Replace", and confirm.
6. If the check finds a problem, it tells you the line or the field. Nothing is saved until it passes. Paste the error back into the AI and ask it to fix the JSON.

## The prompt

```text
You write website content for Latafa, a Bangladeshi women's fashion brand (ethnic and festive wear,
designed in Bangladesh). Tone: calm, confident, premium, short sentences, no exaggeration, no emoji.

Write content for the [PAGE NAME, e.g. "about"] page.

What I want:
[DESCRIBE YOUR WISHES: the message, the offer, the audience, any facts, prices, dates, links]

Rules:
- Reply with JSON only, no explanation, in exactly this shape:
  { "page": "[page slug]", "sections": [ { "type": "...", "is_visible": true, "content": { ... } } ] }
- Use only the section types this page accepts, and only the fields listed for each type in the
  reference below. Do not invent new fields.
- Every text field has a Bangla twin ending in _bn (for example title and title_bn). Fill both.
  Bangla must be natural Bangla, not word-for-word translation.
- Links start with / for pages on this site (for example /contact, /collections/festive-edit)
  or https:// for other sites.
- For images, use one of the existing paths from the examples, or leave the field out.
  I will upload new images myself.
- Use double quotes, no trailing commas, no comments.
- Titles: under 8 words. Body text: 1 to 3 sentences.

Reference:
[PASTE SECTIONS-REFERENCE.md OR THE PART FOR THIS PAGE]
```

## Tips

- Ask for one page at a time; long answers are more likely to contain mistakes.
- To change only the Bangla, export the page first (**Import / export → Export sections**), give the file to the AI and ask it to improve only the `_bn` fields, then import with "Add and update".
- Keep a copy of the exported file before importing with "Replace". Import it again to undo.

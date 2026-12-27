<?php
// Describes the editable parts of the website. The admin panel builds its forms from this.
// Field: name => [type, label, options]. Types: text, area, lines, image, link, email, icon, category.

function schema(): array {
    $eyebrow = ['text', 'Small heading', ['max' => 80]];
    $title = ['text', 'Title', ['req' => true, 'max' => 120]];
    $link = 'A page such as /contact, a section such as #shop, or a full https:// address.';
    $image = ['image', 'Image', []];
    $icon = ['icon', 'Icon', ['hint' => 'Used when there is no image.']];
    $info = ['title' => $title, 'text' => ['area', 'Text', ['max' => 300, 'rows' => 3]], 'icon' => $icon, 'image' => $image];
    return [
        'slides' => ['group' => 'Home page', 'name' => 'Top slides', 'about' => 'The large headline area at the top.', 'item' => 'slide',
            'fields' => ['chip1' => ['text', 'Label 1', ['max' => 60, 'hint' => 'The two labels around the logo.']], 'chip1Text' => ['text', 'Label 1 text', ['max' => 80]], 'chip2' => ['text', 'Label 2', ['max' => 60]], 'chip2Text' => ['text', 'Label 2 text', ['max' => 80]]],
            'items' => ['eyebrow' => $eyebrow, 'title' => $title, 'highlight' => ['text', 'Blue part of the title', ['max' => 80]], 'text' => ['area', 'Text', ['max' => 400, 'rows' => 3]],
                'button' => ['text', 'Button 1', ['max' => 40]], 'link' => ['link', 'Button 1 link', ['hint' => $link]], 'button2' => ['text', 'Button 2', ['max' => 40]], 'link2' => ['link', 'Button 2 link', []],
                'image' => ['image', 'Image', ['hint' => 'Without an image, the Printec logo is shown.']]]],
        'finder' => ['group' => 'Home page', 'name' => 'Toner finder', 'about' => 'Text and printer brands.',
            'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => ['area', 'Text', ['max' => 400, 'rows' => 3]], 'brands' => ['lines', 'Printer brands', ['hint' => 'One brand per line. “Other” is added automatically.', 'rows' => 8, 'count' => 40]]]],
        'categories' => ['group' => 'Home page', 'name' => 'Shop by category', 'about' => 'Printers, scanners, toner and the other tiles.', 'item' => 'category',
            'fields' => ['eyebrow' => $eyebrow, 'title' => $title],
            'items' => ['title' => $title, 'link' => ['link', 'Link', ['hint' => 'Leave empty to show the products of this category. Or enter a page such as /managed-print-services.']], 'image' => $image]],
        'products' => ['group' => 'Home page', 'name' => 'Products', 'about' => 'The product cards with “Add to quote”.', 'item' => 'product',
            'fields' => ['eyebrow' => $eyebrow, 'title' => $title],
            'items' => ['title' => ['text', 'Product name', ['req' => true, 'max' => 120]], 'category' => ['category', 'Category', []], 'points' => ['lines', 'Key points', ['hint' => 'One point per line, up to 6.', 'rows' => 4, 'count' => 6]],
                'price' => ['text', 'Price', ['max' => 40, 'hint' => 'For example AED 450. Leave empty to show “Price on request”.']], 'image' => $image]],
        'benefits' => ['group' => 'Home page', 'name' => 'Benefits bar', 'about' => 'The short row under the products.', 'item' => 'benefit', 'fields' => [], 'items' => $info],
        'services' => ['group' => 'Home page', 'name' => 'Services heading', 'about' => 'The heading above the service tabs.', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title]],
        'steps' => ['group' => 'Home page', 'name' => 'Managed print steps', 'about' => 'Also shown on the Managed Print page.', 'item' => 'step',
            'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => ['area', 'Text', ['max' => 400, 'rows' => 3]]], 'items' => ['title' => $title, 'text' => ['area', 'Text', ['max' => 200, 'rows' => 2]]]],
        'why' => ['group' => 'Home page', 'name' => 'Why choose Printec', 'about' => 'The reason cards.', 'item' => 'reason', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title], 'items' => $info],
        'guides' => ['group' => 'Home page', 'name' => 'Buying guides', 'about' => 'The guide cards.', 'item' => 'guide', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title],
            'items' => ['label' => ['text', 'Label', ['max' => 40]], 'title' => $title, 'text' => ['area', 'Text', ['max' => 300, 'rows' => 3]], 'link' => ['link', 'Link', ['hint' => $link]], 'image' => $image]],
        'industries' => ['group' => 'Home page', 'name' => 'Industries', 'about' => 'Also shown on the About page.', 'item' => 'industry', 'fields' => ['title' => $title], 'items' => ['title' => ['text', 'Name', ['req' => true, 'max' => 60]]]],
        'faq' => ['group' => 'Home page', 'name' => 'Questions', 'about' => 'Common questions and answers.', 'item' => 'question', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title],
            'items' => ['title' => ['text', 'Question', ['req' => true, 'max' => 160]], 'text' => ['area', 'Answer', ['req' => true, 'max' => 1200, 'rows' => 5]]]],
        'about' => ['group' => 'Other pages', 'name' => 'About page', 'about' => 'Text, image and the “How we work” cards.', 'item' => 'card',
            'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => ['area', 'Text', ['max' => 3000, 'rows' => 7, 'hint' => 'Leave an empty line to start a new paragraph.']], 'cardsEyebrow' => ['text', 'Cards: small heading', ['max' => 80]], 'cardsTitle' => ['text', 'Cards: title', ['max' => 120]], 'image' => ['image', 'Image', ['hint' => 'Without an image, the Printec logo is shown.']]],
            'items' => $info],
        'contactPage' => ['group' => 'Other pages', 'name' => 'Contact page', 'about' => 'Headings and image.', 'fields' => ['eyebrow' => $eyebrow, 'title' => ['text', 'Title', ['req' => true, 'max' => 160]], 'quoteTitle' => ['text', 'Form title', ['req' => true, 'max' => 120]], 'image' => $image]],
        'contact' => ['group' => 'Whole website', 'name' => 'Contact details', 'about' => 'Phone, WhatsApp, email, hours and address.',
            'fields' => ['phone' => ['text', 'Phone', ['max' => 40, 'hint' => 'For example +971 4 123 4567.']], 'whatsapp' => ['text', 'WhatsApp', ['max' => 40, 'hint' => 'With country code, for example +971 50 123 4567.']], 'email' => ['email', 'Email', ['hint' => 'Shown on the website.']],
                'hours' => ['area', 'Working hours', ['max' => 200, 'rows' => 2]], 'address' => ['area', 'Address', ['max' => 300, 'rows' => 3]], 'quoteEmail' => ['email', 'Send quote requests to', ['hint' => 'Not shown on the website. Requests are always saved under Quote requests as well.']]]],
        'quote' => ['group' => 'Whole website', 'name' => 'Quote form', 'about' => 'The text next to the form.', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => ['area', 'Text', ['max' => 300, 'rows' => 2]]]],
        'strip' => ['group' => 'Whole website', 'name' => 'Top line', 'about' => 'The thin line above the menu.', 'fields' => ['text' => ['text', 'Text', ['max' => 120, 'hint' => 'Hidden on phones.']], 'bold' => ['text', 'Bold text', ['max' => 80]]]],
        'footer' => ['group' => 'Whole website', 'name' => 'Footer', 'about' => 'Company text and copyright line.', 'fields' => ['text' => ['area', 'Text', ['max' => 300, 'rows' => 3]], 'note' => ['text', 'Copyright line', ['max' => 100]]]],
        'google' => ['group' => 'Whole website', 'name' => 'Google result', 'about' => 'Home page title and text in search results.', 'fields' => ['title' => ['text', 'Title', ['req' => true, 'max' => 120, 'hint' => 'About 60 characters are shown.']], 'text' => ['area', 'Text', ['req' => true, 'max' => 320, 'rows' => 3, 'hint' => 'About 155 characters are shown.']]]],
    ];
}

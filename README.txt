GIOFAY Energy Limited website

Put it online (cPanel or any host with PHP 8 or newer)
1. Upload everything in this folder into public_html.
2. In cPanel, create an email account on your domain, for example website@your-domain.com.
3. Open contact.php and change MAIL_FROM to that address.
4. Send yourself a test from the contact page. Messages go to giofayenergy@gmail.com (MAIL_TO in contact.php).
5. Turn on SSL in cPanel so the address starts with https.

Where things are
index.html, about.html, services.html, safety.html, contact.html   the five pages
css/site.css      colours, type and layout (brand colours are at the top)
js/site.js        menu, service panels, job pipeline, contact form
img/              logo and photographs
fonts/            Archivo and Source Sans 3 (free, Open Font License)

The menu and footer are repeated in each page. If you change a link in one, change it in all five.

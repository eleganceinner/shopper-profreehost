SHOPPER DEMO — PROFREEHOST DEPLOYMENT PACKAGE

গুরুত্বপূর্ণ: এই ZIP-টি source/deployment preparation package; এটি এখনো সম্পূর্ণ ready-to-run নয়।

যা পরিবর্তন করা হয়েছে:
1) htdocs root index.php এখন সঠিকভাবে ./vendor ও ./bootstrap/app.php লোড করে।
2) .htaccess public/ এর static assets serve করার rewrite rule এবং sensitive directory protection রাখে।
3) install.php database connection, APP_KEY, .env, migrations, seeders, storage link এবং install lock তৈরির browser workflow দেয়।
4) StoreConfigSeeder numeric currency ID ব্যবহার না করে BDT code দিয়ে currency resolve করে।
5) Faker production dependency করা হয়েছে, কারণ demo database seeders fake() ব্যবহার করে।

এখনো যা অনুপস্থিত:
- vendor/ Composer dependencies
- public/build/ Vite compiled assets এবং manifest.json

এই দুইটি ছাড়া ওয়েবসাইট চালু হবে না। এই পরিবেশে Composer/NPM registry-তে DNS/network access নেই; তাই dependencies install/build করে ZIP-এ যোগ করা সম্ভব হয়নি।

ইনস্টলারের আগে করণীয় (যখন পূর্ণ build package পাওয়া যাবে):
- ZIP-এর সব ফাইল htdocs-এ Extract করুন।
- ProFreeHost MySQL Databases থেকে database/user তৈরি করুন।
- https://আপনার-ডোমেইন/install.php খুলে database তথ্য, store name, admin email ও password দিন।
- সফল হলে install.php মুছে ফেলুন; storage/installed.lock রেখে দিন।
- phpinfo.php বা অন্য diagnostic file থাকলে মুছে ফেলুন।

নিরাপত্তা:
- APP_DEBUG=false রাখা হয়েছে।
- বাস্তব admin password কাউকে দেবেন না।
- ProFreeHost-এর file permissions প্রয়োজনমতো storage ও bootstrap/cache-এ write access দিন।
- Seed data-তে demo products-এর BDT price নেই; Admin panel-এ বাস্তব পণ্যের BDT price সেট করতে হবে।

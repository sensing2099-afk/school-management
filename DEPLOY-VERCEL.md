# ដាក់សាកល្បងលើ Vercel (Deploy to Vercel)

គម្រោងនេះរៀបចំរួចសម្រាប់ Vercel ហើយ (`vercel.json`, `api/index.php`)។
ប្រើ PHP runtime សហគមន៍ **vercel-php@0.7.4 (PHP 8.3)** — Vercel ដំឡើង Composer ឱ្យដោយស្វ័យប្រវត្តិ។

## របៀបទី ១ — ប្រើ GitHub (ងាយបំផុត មិនចាំបាច់វាយពាក្យបញ្ជា)

1. **បង្កើត Repository ថ្មី** នៅ https://github.com/new (ឧ. `school-management`, Private ក៏បាន)។
2. **Upload ឯកសារ**: ចុច "uploading an existing file" ហើយអូសថតឯកសារទាំងអស់ក្នុង `school-management` ចូល
   (ឬប្រើ GitHub Desktop)។ ⚠ កុំ upload `.env` និងថត `vendor`។
   ត្រូវប្រាកដថាមាន `database/demo/demo.sqlite` (ទិន្នន័យសាកល្បង)។
3. ចូល https://vercel.com/new → **Import** Repository នោះ។
   - Framework Preset: **Other**
   - Build Command / Output Directory: ទុកទទេ
4. (ស្រេចចិត្ត ក្នុងរបៀបសាកល្បង) បើក **Environment Variables** ហើយបន្ថែម — បើមិនបន្ថែម ប្រព័ន្ធបង្កើត key ពី Project ID ដោយស្វ័យប្រវត្តិ។ សម្រាប់ទិន្នន័យពិត ត្រូវតែបន្ថែម៖

   | Name | Value |
   |---|---|
   | `APP_KEY` | `base64:...` (យកពីសារ Claude ឬវាយ `php artisan key:generate --show`) |

5. ចុច **Deploy** → រង់ចាំ ២-៤ នាទី → បើក `https://ឈ្មោះគម្រោង.vercel.app`

ចូលដោយគណនីសាកល្បង (ពាក្យសម្ងាត់ `Demo@2026`): `superadmin` · `principal` · `teacher6` · `teacher5` · `viewer`
(មានបង្ហាញនៅទំព័រចូល ចុចលើឈ្មោះដើម្បីបំពេញស្វ័យប្រវត្តិ)។

## របៀបទី ២ — Vercel CLI

```bash
npm i -g vercel
cd school-management
vercel                 # ឆ្លើយសំណួរ: link → create new project
vercel env add APP_KEY # បិទភ្ជាប់ key
vercel --prod
```

## ⚠ ត្រូវដឹង: ទិន្នន័យក្នុងរបៀបសាកល្បង (DEMO_MODE)

Vercel គ្មានថាសរឹងអចិន្ត្រៃយ៍ទេ (Serverless)។ ក្នុងរបៀបសាកល្បង database SQLite ត្រូវបានចម្លងទៅ `/tmp` រាល់ពេលម៉ាស៊ីនចាប់ផ្ដើម៖
- អ្វីដែលអ្នកបញ្ចូល (ពិន្ទុ សិស្សថ្មី ...) **អាចបាត់** ក្រោយពីប៉ុន្មាននាទីគ្មានអ្នកប្រើ ឬពេល Deploy ថ្មី
- ម៉ាស៊ីនច្រើនដំណើរការព្រមគ្នា អាចមើលឃើញទិន្នន័យខុសគ្នាបន្តិចបន្តួច
- រូបថតដែល upload មិនរក្សាទុក

ល្អសម្រាប់ **បង្ហាញ/សាកល្បងមុខងារ**។ មិនត្រូវប្រើជាមួយទិន្នន័យសិស្សពិតទេ (គេហទំព័រសាធារណៈ)។

## ចង់ឱ្យទិន្នន័យនៅជាប់? ភ្ជាប់ MySQL ខាងក្រៅ (ឥតគិតថ្លៃ)

ឧទាហរណ៍ **TiDB Cloud Serverless** (https://tidbcloud.com — ត្រូវគ្នានឹង MySQL មានកម្រិតឥតគិតថ្លៃ) ឬ **Aiven MySQL**។

1. បង្កើត Cluster → Database ឈ្មោះ `school_management` → យក Host / Port / User / Password
2. នៅ Vercel → Settings → Environment Variables បន្ថែម (Override តម្លៃក្នុង vercel.json)៖

   | Name | Value |
   |---|---|
   | `DB_CONNECTION` | `mysql` |
   | `DB_HOST` | host ពី TiDB/Aiven |
   | `DB_PORT` | `4000` (TiDB) ឬ port ពី Aiven |
   | `DB_DATABASE` | `school_management` |
   | `DB_USERNAME` / `DB_PASSWORD` | ពី TiDB/Aiven |
   | `MYSQL_ATTR_SSL_CA` | `/etc/pki/tls/certs/ca-bundle.crt` |
   | `DEMO_MODE` | `false` |
   | `SESSION_DRIVER` | `cookie` |

3. បង្កើតតារាងពីកុំព្យូទ័ររបស់អ្នក: ដាក់ព័ត៌មានដូចគ្នាក្នុង `.env` រួចវាយ
   `php artisan migrate --seed` (និង `php artisan school:import-workbook ...` បើចង់)
4. Redeploy។

## បញ្ហាដែលអាចជួប

| បញ្ហា | ដំណោះស្រាយ |
|---|---|
| ទំព័រ "APP_KEY មិនទាន់កំណត់" | បន្ថែម `APP_KEY` ហើយ Redeploy |
| 500 Server Error | បណ្ដោះអាសន្នកំណត់ `APP_DEBUG=true` ដើម្បីមើលកំហុស ឬមើល Vercel → Logs |
| Build បរាជ័យ ដោយសារកំណែ Node.js | Settings → General → Node.js Version ជ្រើស 20.x ឬ 22.x |
| CSS/ពុម្ពអក្សរមិនចេញ | ពិនិត្យថាថត `public/vendor` និង `public/css` ត្រូវបាន upload |

# جدول مطابقة المانحين والتصنيفات (قصص المايكرو)

للفريق: بنعبّي هالجدول مرة وحدة، وبعدها بيتنقل لملف [`config/micro_story_mapping.php`](../config/micro_story_mapping.php). بدونه الاستيراد والمزامنة ما بيشتغلوا لأي قصة، وبيوقفوا برسالة بتقول أي مانح أو تصنيف ناقص. ما في تخمين: أي اسم مو موجود بالجدول بيتوقف عنده الاستيراد.

آخر قراءة للقيم من قاعدة الموقع الحالية (`hcsyria_db`، قراءة فقط): 18 كانون الأول 2026.

## كيف بتعرفوا أسماء المايكرو

الاسم لازم يطابق بالحرف الاسم **الإنكليزي** يلي بيطلّعه المايكرو (`donor_en` و`category_en` بالـ view `website_story_export`). مسؤول المايكرو بيقدر يعطيكم القائمتين الكاملتين، أو بتجيبوهم من القصص المرسلة هلق:

```sql
SELECT DISTINCT donor_en    FROM website_story_export ORDER BY donor_en;
SELECT DISTINCT category_en FROM website_story_export ORDER BY category_en;
```

القصص يلي ما انبعتت بعد ما رح تظهر هون، فالأفضل ياخدوا القائمة الكاملة من جداول المايكرو نفسها.

## 1. المانحون

اكتبوا بالعمود الأيمن اسم المانح بالمايكرو، قدّام المانح المقابل بالموقع. المانحون يلي `is_micro = 0` ما بيصلحوا للمشاريع الصغيرة (الاستيراد بيرفضهم)، فما حطيتهم هون.

| رقم الموقع | المانح بالموقع | الاسم بالمايكرو (`donor_en`) |
|---|---|---|
| 1 | Caritas Poland | |
| 2 | SALT | |
| 3 | L'Œuvre d'Orient | |
| 5 | Kerk in Act | |
| 7 | IF | |
| 8 | Hungary Helps | |
| 9 | Lamarck | |
| 10 | Alma | |
| 11 | ACN | |
| 12 | MCC | |
| 13 | Missio | |
| 14 | Polish aid | |
| 19 | Syriac Cross | |

مانحو الموقع يلي ما انحطوا لأنهم مو للمشاريع الصغيرة: Saint Nicholas (4)، Manos Unidas (6)، Religious of Jesus and Mary (15)، Redemptoris (16)، CDCS (17)، ville-de-paris (18)، GIZ (20)، Syriac Cross Germany (21)، Région Sud (23). إذا مانح منهم مستعمل بالمايكرو، لازم نقرر إذا بنفعّله للمشاريع الصغيرة (`is_micro`) قبل المطابقة.

## 2. التصنيفات

كل تصنيف بالمايكرو بيحتاج قيمتين: **النوع** و**التصنيف الفرعي**. النوع إما 1 (Micro Project) أو 2 (Rehabilitation) أو 3 (Agricultural Project).

| رقم النوع | النوع |
|---|---|
| 1 | Micro Project |
| 2 | Rehabilitation |
| 3 | Agricultural Project |

| رقم التصنيف الفرعي | التصنيف الفرعي | تحت التصنيف |
|---|---|---|
| 1 | Taxi | Vehicles |
| 2 | Other Vehicles | Vehicles |
| 10 | Car Craft | Vehicles |
| 4 | Food | Retailers |
| 7 | Shop | Retailers |
| 3 | Clothes Craft | Crafts |
| 6 | Crafts | Crafts |
| 8 | Service | Services |
| 12 | Beauty | Services |
| 13 | Media | Services |
| 15 | Medical | Services |
| 17 | Maintenance | Services |
| 16 | Agricultural | Rural Projects |
| 18 | Livestock | Rural Projects |
| 19 | Agricultural Vehicles | Rural Projects |
| 11 | Artistic Craft | Culture |
| 14 | Music | Culture |

اكتبوا هون كل تصنيف بالمايكرو مع النوع والتصنيف الفرعي:

| الاسم بالمايكرو (`category_en`) | رقم النوع | رقم التصنيف الفرعي |
|---|---|---|
| | | |

## 3. بعد ما يتعبّى

بتنقلوا القيم لـ [`config/micro_story_mapping.php`](../config/micro_story_mapping.php) بهالشكل (الاسم بالحرف متل المايكرو):

```php
'donors' => [
    'Caritas Poland' => 1,
    'SALT' => 2,
],
'categories' => [
    'Taxi' => ['type' => 1, 'sub_category' => 1],
],
```

ملاحظات:
- الأرقام هي أرقام قاعدة الموقع الحالية. إذا انضاف مانح أو تصنيف جديد بالموقع، بنضيفه هون وبالجدول.
- الجدول بيستعمله كمان الأمر الليلي: مانح أو تصنيف بدون مطابقة بيضل متل ما هو بالموقع وبيظهر بملخص المزامنة بعدّاد «بدون مطابقة».

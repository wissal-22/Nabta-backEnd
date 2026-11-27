<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Parcel;
use App\Models\IrrigationLog;
use App\Models\WeatherAlert;
use App\Models\CropLog;
use App\Models\DiseaseDiagnostic;
use App\Models\AgriculturalAdvice;
use App\Models\TechnicianMessage;
use Carbon\Carbon;

class NabtaSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Parcelles de la région des Rhamna
        $p1 = Parcel::create([
            'name' => 'Verger Olivier Picholine (Parcelle Nord)',
            'douar' => 'Ben Guerir (Sidi Bou Othmane)',
            'crop_type' => 'Olivier (Picholine marocaine)',
            'area_ha' => 4.5,
            'soil_type' => 'Argilo-limoneux',
            'irrigation_system' => 'Goutte-à-goutte (Netafim 4L/h)',
            'planting_date' => '2019-02-15',
            'has_sensor' => true,
            'sensor_id' => 'RH-LORA-0104',
            'moisture_20cm' => 28.4, // un peu bas, arrosage recommandé
            'moisture_40cm' => 38.1,
            'soil_temp' => 23.2,
            'ndvi_index' => 0.74,
            'health_status' => 'Bonne',
            'target_water_daily_m3' => 14.5,
            'notes' => 'Oliviers adultes en phase de grossissement des olives. Taille d\'aération effectuée en mars.',
        ]);

        $p2 = Parcel::create([
            'name' => 'Champs Céréales - Blé Dur Karim',
            'douar' => 'Skhour Rhamna',
            'crop_type' => 'Blé dur (Variété Karim)',
            'area_ha' => 8.0,
            'soil_type' => 'Sablo-limoneux',
            'irrigation_system' => 'Aspersion (Rampes mobiles)',
            'planting_date' => '2025-11-20',
            'has_sensor' => true,
            'sensor_id' => 'RH-LORA-0219',
            'moisture_20cm' => 22.0, // Stress hydrique débutant
            'moisture_40cm' => 30.5,
            'soil_temp' => 25.1,
            'ndvi_index' => 0.61,
            'health_status' => 'Stress Modéré',
            'target_water_daily_m3' => 28.0,
            'notes' => 'Stade épiaison. Sensible au stress hydrique par vent d\'Est (Chergui).',
        ]);

        $p3 = Parcel::create([
            'name' => 'Maraîchage Oignon Rouge & Piment',
            'douar' => 'Bouchane',
            'crop_type' => 'Maraîchage (Oignon / Piment)',
            'area_ha' => 2.2,
            'soil_type' => 'Argilo-limoneux riche',
            'irrigation_system' => 'Goutte-à-goutte sous paillage',
            'planting_date' => '2026-03-01',
            'has_sensor' => true,
            'sensor_id' => 'RH-LORA-0382',
            'moisture_20cm' => 36.8, // Humidité optimale
            'moisture_40cm' => 44.2,
            'soil_temp' => 21.8,
            'ndvi_index' => 0.82,
            'health_status' => 'Excellente',
            'target_water_daily_m3' => 11.0,
            'notes' => 'Irrigation fractionnée matinale. Économie d\'eau de 42% constatée.',
        ]);

        $p4 = Parcel::create([
            'name' => 'Grenadiers Sefri & Cumin Beldi',
            'douar' => 'Labrikiyne',
            'crop_type' => 'Grenadier (Variété Sefri)',
            'area_ha' => 3.0,
            'soil_type' => 'Calcaire-caillouteux',
            'irrigation_system' => 'Goutte-à-goutte double rampe',
            'planting_date' => '2021-04-10',
            'has_sensor' => false,
            'sensor_id' => null,
            'moisture_20cm' => 31.0,
            'moisture_40cm' => 39.0,
            'soil_temp' => 24.0,
            'ndvi_index' => 0.69,
            'health_status' => 'Bonne',
            'target_water_daily_m3' => 9.5,
            'notes' => 'Parcelle pilote sans sonde connectée (calcul par bilan hydrique ETo x Kc).',
        ]);

        // 2. Logs d'irrigation et économies d'eau
        $today = Carbon::today();
        
        for ($i = 14; $i >= 0; $i--) {
            $logDate = $today->copy()->subDays($i);
            
            // Log for P1 (Olivier)
            $tradVolume = 24.0; // Mode traditionnel sans Nabta
            $nabtaVolume = ($i % 2 === 0) ? 14.5 : 0.0; // irrigation un jour sur deux
            $saved = $tradVolume - $nabtaVolume;
            
            IrrigationLog::create([
                'parcel_id' => $p1->id,
                'date' => $logDate->toDateString(),
                'recommended_irrigate' => ($i % 2 === 0),
                'recommended_duration_min' => ($i % 2 === 0) ? 90 : 0,
                'recommended_volume_m3' => $nabtaVolume,
                'actual_duration_min' => ($i % 2 === 0) ? 90 : 0,
                'actual_volume_m3' => $nabtaVolume,
                'water_saved_m3' => max(0, $saved),
                'savings_percent' => ($tradVolume > 0) ? round(($saved / $tradVolume) * 100, 1) : 0,
                'status' => 'completed',
                'recommendation_reason' => ($i % 2 === 0) 
                    ? 'Humidité sol à 28% (seuil 30%). ETo Rhamna: 5.8 mm. Irrigation ciblée de 14.5 m³ suffisante.'
                    : 'Sol encore humide à 40cm. Éviter le sur-arrosage. Réserve en eau suffisante.',
            ]);

            // Log for P2 (Blé)
            if ($i <= 10) {
                IrrigationLog::create([
                    'parcel_id' => $p2->id,
                    'date' => $logDate->toDateString(),
                    'recommended_irrigate' => ($i % 3 === 0),
                    'recommended_duration_min' => ($i % 3 === 0) ? 120 : 0,
                    'recommended_volume_m3' => ($i % 3 === 0) ? 28.0 : 0.0,
                    'actual_duration_min' => ($i % 3 === 0) ? 120 : 0,
                    'actual_volume_m3' => ($i % 3 === 0) ? 28.0 : 0.0,
                    'water_saved_m3' => 12.0,
                    'savings_percent' => 30.0,
                    'status' => 'completed',
                    'recommendation_reason' => 'Apport d\'eau ciblé selon coefficient cultural Kc = 1.05.',
                ]);
            }
        }

        // 3. Alertes Météo Rhamna
        WeatherAlert::create([
            'title' => 'Alerte Chergui & Pic de Chaleur (>39°C)',
            'title_ar' => 'إنذار رياح الشرقي وموجة حر شديدة (>39°م)',
            'alert_type' => 'canicule_chergui',
            'severity' => 'danger',
            'description' => 'Vent sec et chaud de secteur Est (Chergui) soufflant sur la province des Rhamna pendant 48 heures. Évaporation hydrique maximale (ETo > 7.1 mm/j).',
            'description_ar' => 'رياح شرقية حارة وجافة (الشرقي) على إقليم الرحامنة لمدة 48 ساعة مع ارتفاع التبخر.',
            'recommended_action' => 'Irriguer impérativement la nuit ou avant 06h du matin. Éviter tout traitement phytosanitaire en journée. Renforcer le paillage sur les jeunes plants.',
            'recommended_action_ar' => 'يجب السقي ليلاً أو قبل 6 صباحاً لتفادي تبخر المياه. تأجيل رش الأدوية.',
            'province' => 'Rhamna (Ben Guerir - Skhour)',
            'valid_until' => Carbon::now()->addDays(2),
            'sms_sent' => true,
            'whatsapp_sent' => true,
        ]);

        WeatherAlert::create([
            'title' => 'Risque de Stress Hydrique Élevé sur Céréales',
            'title_ar' => 'خطر إجهاد مائي على الحبوب',
            'alert_type' => 'secheresse',
            'severity' => 'warning',
            'description' => 'Déficit pluviométrique de 65% sur la région. Les réserves du sol sont au niveau critique sur les parcelles non paillées.',
            'description_ar' => 'عجز مطري بنسبة 65% بالمنطقة. رطوبة التربة وصلت إلى مستوى حرج.',
            'recommended_action' => 'Privilégier l\'irrigation déficitaire contrôlée (RDI) sur les céréales pour sauver la nouaison.',
            'recommended_action_ar' => 'تطبيق الري التكميلي المضبوط للحفاظ على المحصول.',
            'province' => 'Rhamna',
            'valid_until' => Carbon::now()->addDays(5),
            'sms_sent' => true,
            'whatsapp_sent' => false,
        ]);

        WeatherAlert::create([
            'title' => 'Vents Modérés du Sud-Ouest favorables aux traitements',
            'title_ar' => 'رياح معتدلة مناسبة للمعالجة الوقائية',
            'alert_type' => 'vent_fort',
            'severity' => 'info',
            'description' => 'Conditions calmes attendues après-demain entre 07h00 et 10h00.',
            'description_ar' => 'أجواء ملائمة وهادئة صباح بعد غد لإجراء المعالجات الوقائية.',
            'recommended_action' => 'Fenêtre météo idéale pour les applications foliaires de cuivre ou d\'engrais soluble.',
            'recommended_action_ar' => 'فرصة مثالية لرش النحاس أو المغذيات الورقية.',
            'province' => 'Rhamna',
            'valid_until' => Carbon::now()->addDays(3),
            'sms_sent' => false,
            'whatsapp_sent' => false,
        ]);

        // 4. Carnet de culture (Crop logs)
        CropLog::create([
            'parcel_id' => $p1->id,
            'date' => Carbon::now()->subDays(12)->toDateString(),
            'operation_type' => 'fertilisation',
            'title' => 'Fertilisation potassique par fertigation',
            'product_used' => 'Sulfate de Potassium (0-0-50)',
            'dosage' => '25 kg/ha',
            'observations' => 'Injecté via le système goutte-à-goutte pour soutenir le grossissement des olives.',
            'technician_verified' => true,
        ]);

        CropLog::create([
            'parcel_id' => $p1->id,
            'date' => Carbon::now()->subDays(5)->toDateString(),
            'operation_type' => 'traitement',
            'title' => 'Traitement préventif contre l\'Œil de paon',
            'product_used' => 'Bouillie bordelaise (Cuivre)',
            'dosage' => '300 g / 100 L eau',
            'observations' => 'Application par pulvérisateur à dos sur feuilles basses suite à l\'élévation de l\'hygrométrie.',
            'technician_verified' => true,
        ]);

        CropLog::create([
            'parcel_id' => $p2->id,
            'date' => Carbon::now()->subDays(20)->toDateString(),
            'operation_type' => 'irrigation',
            'title' => 'Irrigation d\'appoint de 25 mm',
            'product_used' => 'Eau de puits (conductivité 1.8 mS/cm)',
            'dosage' => '200 m³/ha',
            'observations' => 'Arrosage de nuit par rampes mobiles après recommandation Nabta.',
            'technician_verified' => true,
        ]);

        CropLog::create([
            'parcel_id' => $p3->id,
            'date' => Carbon::now()->subDays(2)->toDateString(),
            'operation_type' => 'desherbage',
            'title' => 'Désherbage manuel et binage interlignes',
            'product_used' => 'Manuel (Sans désherbant chimique)',
            'dosage' => 'Parcelle entière',
            'observations' => 'Aère la surface du sol et limite les pertes d\'eau par capillarité.',
            'technician_verified' => true,
        ]);

        // 5. Diagnostics IA pré-enregistrés
        DiseaseDiagnostic::create([
            'parcel_id' => $p1->id,
            'crop_name' => 'Olivier (Olea europaea)',
            'disease_name' => 'Œil de paon de l\'olivier (Spilocaea oleagina)',
            'disease_name_ar' => 'عين الطاووس في الزيتون',
            'pathogen' => 'Spilocaea oleagina (Champignon foliaire)',
            'confidence' => 96.4,
            'severity' => 'Moyen',
            'symptoms' => 'Taches circulaires concentriques vert foncé avec halo jaunâtre ressemblant à des ocelles de paon, provoquant une chute prématurée des feuilles.',
            'symptoms_ar' => 'بقع دائرية خضراء داكنة محاطة بهالة صفراء تشبه عيون الطاووس، تؤدي إلى تساقط الأوراق.',
            'bio_treatment' => 'Pulvérisation d\'oxychlorure de cuivre ou bouillie bordelaise (20%). Aérer la canopée par une taille d\'éclaircie pour réduire l\'humidité.',
            'bio_treatment_ar' => 'الرش بمركبات النحاس (المحلول البوردوي) وتقليم الأغصان الكثيفة لتهوية الشجرة.',
            'conventional_treatment' => 'Fongicide à base de difénoconazole ou tébuconazole homologué ONSSA lors des périodes humides.',
            'conventional_treatment_ar' => 'مبيد فطري جهازي مرخص من طرف مكتب السلامة الصحية (ONSSA).',
            'image_url' => 'olive_peacock_eye.jpg',
        ]);

        DiseaseDiagnostic::create([
            'parcel_id' => $p2->id,
            'crop_name' => 'Blé dur',
            'disease_name' => 'Rouille jaune / brune du blé (Puccinia striiformis)',
            'disease_name_ar' => 'الصدأ الأصفر في القمح',
            'pathogen' => 'Puccinia striiformis f. sp. tritici',
            'confidence' => 93.8,
            'severity' => 'Élevé',
            'symptoms' => 'Pustules linéaires jaune orangé alignées le long des nervures des feuilles de blé. Ralentissement de la photosynthèse.',
            'symptoms_ar' => 'بثور صفراء برتقالية خطية على طول عروق أوراق القمح، تؤدي لجفاف السنابل.',
            'bio_treatment' => 'Utilisation préventive de variétés tolérantes (Karim, Marzak). Traitement foliaire à l\'extrait de prêle et bicarbonate de potassium.',
            'bio_treatment_ar' => 'زراعة أصناف مقاومة واستعمال مستخلصات طبيعية مقوية.',
            'conventional_treatment' => 'Traitement rapide aux triazoles (azoxystrobine + propiconazole) avant l\'apparition sur la dernière feuille.',
            'conventional_treatment_ar' => 'مبيد فطري من عائلة التريازول معتمد لحماية الورقة الأخيرة.',
            'image_url' => 'wheat_rust.jpg',
        ]);

        DiseaseDiagnostic::create([
            'parcel_id' => $p3->id,
            'crop_name' => 'Maraîchage (Tomate / Oignon)',
            'disease_name' => 'Mildiou & Stress Hydrique Salin',
            'disease_name_ar' => 'البياض الزغبي والإجهاد الملحي',
            'pathogen' => 'Phytophthora infestans',
            'confidence' => 91.5,
            'severity' => 'Moyen',
            'symptoms' => 'Taches huileuses brunes à la face supérieure des feuilles, feutrage blanchâtre au revers par temps humide.',
            'symptoms_ar' => 'بقع بنية زيتية على الوجه العلوي للأوراق مع زغب أبيض في الأسفل.',
            'bio_treatment' => 'Décoction de prêle, purin d\'ail et soufre mouillable. Ne jamais mouiller le feuillage pendant l\'arrosage.',
            'bio_treatment_ar' => 'استعمال الكبريت ومستخلص الثوم، وتجنب تبليل الأوراق أثناء الري.',
            'conventional_treatment' => 'Fongicides pénétrants (Cymoxanil + Mancozèbe).',
            'conventional_treatment_ar' => 'مبيدات وقائية وعلاجية مرخصة.',
            'image_url' => 'tomato_blight.jpg',
        ]);

        // 6. Conseils agricoles saisonniers Rhamna
        AgriculturalAdvice::create([
            'season' => 'Printemps / Été',
            'category' => 'irrigation',
            'title_fr' => 'Stratégie d\'irrigation déficitaire de l\'olivier en période de canicule',
            'title_ar' => 'استراتيجية الري الناقص الموضعي للزيتون في الصيف',
            'content_fr' => 'Dans le contexte semi-aride des Rhamna, l\'olivier tolère un stress modéré pendant la phase de durcissement du noyau (juillet-août). Réduisez les apports à 50% de l\'ETc pendant cette phase pour concentrer l\'eau sur le grossissement des fruits en septembre-octobre.',
            'content_ar' => 'في مناخ الرحامنة شبه الجاف، تتحمل شجرة الزيتون نقصاً مؤقتاً في الماء خلال مرحلة تصلب النواة. يمكن خفض الري بنسبة 50% لتوفير المخزون المائي لمرحلة تكبير الحبات في الخريف.',
            'content_darija' => 'الزيتون فمنطقة الرحامنة كيصبر للعطش فاش كتكون النواة كتقساح. نقص الما فالصيف بـ 50% وخزن الما باش تروي مزيان فالخريف فاش كيكبرو الحبات.',
            'source' => 'Centre Régional ONCA Ben Guerir & INRA',
            'priority' => 1,
        ]);

        AgriculturalAdvice::create([
            'season' => 'Toute l\'année',
            'category' => 'sol',
            'title_fr' => 'Techniques de paillage (Mulching) pour limiter l\'évaporation',
            'title_ar' => 'تقنية التغطية (Mulching) للحفاظ على رطوبة التربة',
            'content_fr' => 'L\'installation d\'une couche de paille de blé ou de broyat d\'olivier de 10 cm au pied des arbres permet d\'économiser jusqu\'à 35% d\'eau en bloquant l\'évaporation directe et en maintenant les racines au frais.',
            'content_ar' => 'وضع طبقة من قش القمح أو بقايا تقليم الزيتون (10 سم) حول جذوع الأشجار يوفر 35% من ماء السقي ويحمي الجذور من حرارة الصيف.',
            'content_darija' => 'دير التبن ولا بقايا الزبير ديال الزيتون (10 سنتيم) داير بالشجرة. غادي توفر كتر من 35% ديال الما وغتبقى الأرض باردة.',
            'source' => 'UM6P - Département AgroBioSciences',
            'priority' => 2,
        ]);

        AgriculturalAdvice::create([
            'season' => 'Automne',
            'category' => 'fertilisation',
            'title_fr' => 'Amendement organique des sols légers des Rhamna',
            'title_ar' => 'التسميد العضوي للأراضي الخفيفة في الرحامنة',
            'content_fr' => 'Les sols de la province présentent un faible taux de matière organique (<1.2%). Un apport de fumier bien décomposé ou de compost (15 tonnes/ha) améliore la capacité de rétention en eau de plus de 40%.',
            'content_ar' => 'تربة إقليم الرحامنة تفتقر للمادة العضوية. إضافة الغبار المخمر أو الكومبوست (15 طن للهكتار) يرفع قدرة الأرض على حبس الماء بـ 40%.',
            'content_darija' => 'الأرض فالرحامنة ناقصاها المادة العضوية. دير الغبار طايب مزيان باش الأرض تشد الما مزيان وما يضيعش فالغرق.',
            'source' => 'Conseillers Agricoles Rhamna',
            'priority' => 3,
        ]);

        // 7. Messages Techniciens / Coopératives
        TechnicianMessage::create([
            'farmer_name' => 'El Haj Mohamed Ettazi',
            'farmer_phone' => '+212 6 61 24 88 12',
            'douar' => 'Douar Ouled Zaid (Sidi Bou Othmane)',
            'message' => 'Salam, j\'ai remarqué un jaunissement sur les pointes des feuilles d\'olivier après le vent de Chergui. Est-ce un manque d\'eau ou un problème de sel dans le puits ?',
            'reply' => 'Wa alaykoum salam El Haj Mohamed. Nous avons analysé la sonde RH-LORA-0104: le sol est sec en surface (21%) mais correct à 40cm. C\'est un stress thermique dû au Chergui. Faites une irrigation courte de nuit (45 min) et appliquez un biostimulant foliaire anti-stress.',
            'technician_name' => 'Ing. Mehdi Alami (ONCA Ben Guerir)',
            'status' => 'answered',
        ]);

        TechnicianMessage::create([
            'farmer_name' => 'Abderrahim Lamrini (Coopérative Al Amal)',
            'farmer_phone' => '+212 6 72 45 90 33',
            'douar' => 'Skhour Rhamna',
            'message' => 'Nous souhaitons équiper 12 nouvelles parcelles de la coopérative avec les sondes connectées Nabta. Quelle est la démarche pour la subvention Génération Green ?',
            'reply' => null,
            'technician_name' => null,
            'status' => 'pending',
        ]);

        // 8. Demo Users for Nabta Platform
        \App\Models\User::firstOrCreate(
            ['email' => 'haj.miloud@nabta.ma'],
            [
                'name' => 'Haj Miloud Ben Salem',
                'password' => bcrypt('nabta2026'),
                'role' => 'agriculteur',
                'phone' => '0661234567',
                'douar' => 'Douar Sidi Bou Othmane (Rhamna)',
                'cin' => 'EE452109',
                'avatar' => 'farmer'
            ]
        );

        \App\Models\User::firstOrCreate(
            ['email' => 'samir.onca@nabta.ma'],
            [
                'name' => 'Ing. Samir El Amrani',
                'password' => bcrypt('nabta2026'),
                'role' => 'conseiller',
                'phone' => '0662345678',
                'douar' => 'Centre ONCA Ben Guerir',
                'cin' => 'BK339012',
                'avatar' => 'advisor'
            ]
        );

        \App\Models\User::firstOrCreate(
            ['email' => 'fatima.um6p@nabta.ma'],
            [
                'name' => 'Dr. Fatima-Zahra Alami',
                'password' => bcrypt('nabta2026'),
                'role' => 'chercheur',
                'phone' => '0663456789',
                'douar' => 'Chaire Eau & Agronomie UM6P',
                'cin' => 'M981044',
                'avatar' => 'researcher'
            ]
        );
    }
}

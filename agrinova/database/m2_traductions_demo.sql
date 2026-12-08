-- ============================================================
-- AgriNoVa — Module 2 : traductions de démonstration (anglais et arabe) des 9 produits de démo
-- À exécuter APRÈS m2_traductions.sql et materiel_photos.sql (phpMyAdmin → base agrinova → onglet SQL).
-- Traductions « valide » : elles s'affichent dès qu'on choisit English ou العربية dans le catalogue.
-- Peut être relancé sans doublon (une traduction par produit et par langue).
-- ============================================================

INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'en', 'Soil moisture sensor', 'Long-range connected sensor', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Capteur d’humidité du sol'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'ar', 'مستشعر رطوبة التربة', 'مستشعر متصل بعيد المدى', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Capteur d’humidité du sol'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'en', 'AgriFly surveillance drone', '35-minute flight time, multispectral camera', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Drone de surveillance AgriFly'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'ar', 'طائرة مراقبة AgriFly', 'مدة طيران 35 دقيقة، كاميرا متعددة الأطياف', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Drone de surveillance AgriFly'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'en', 'Connected weather station', 'Temperature, rain, wind and air humidity, frost alerts on your phone', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Station météo connectée'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'ar', 'محطة طقس متصلة', 'الحرارة والأمطار والرياح ورطوبة الهواء، مع تنبيهات الصقيع على الهاتف', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Station météo connectée'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'en', 'AI diagnostic camera', 'Macro camera for your phone: sharp leaf photos for the AI Diagnosis', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Caméra de diagnostic IA'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'ar', 'كاميرا التشخيص بالذكاء الاصطناعي', 'كاميرا ماكرو تُثبَّت على الهاتف: صور واضحة للأوراق من أجل التشخيص بالذكاء الاصطناعي', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Caméra de diagnostic IA'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'en', '1-hectare drip irrigation kit', 'Pipes, self-regulating drippers, filter and fittings for one hectare', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Kit goutte à goutte 1 ha'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'ar', 'طقم الري بالتنقيط لهكتار واحد', 'أنابيب ومنقطات ذاتية التنظيم ومرشح ووصلات لهكتار واحد', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Kit goutte à goutte 1 ha'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'en', 'Connected solenoid valve', 'Schedule watering from your phone, works with soil moisture sensors', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Électrovanne connectée'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'ar', 'صمام كهربائي متصل', 'برمجة الري من الهاتف، متوافق مع مستشعرات رطوبة التربة', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Électrovanne connectée'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'en', 'Cordless electric pruner', 'Cuts up to 30 mm, battery lasts a full day of olive pruning', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Sécateur électrique sans fil'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'ar', 'مقص تقليم كهربائي لاسلكي', 'يقص حتى 30 مم، بطارية تكفي يوماً كاملاً لتقليم الزيتون', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Sécateur électrique sans fil'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'en', 'Olive harvesting shaker comb', 'Battery-powered telescopic pole for harvesting olives', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Peigne vibreur pour olives'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'ar', 'مشط هزاز لجني الزيتون', 'عصا تلسكوبية تعمل بالبطارية لجني الزيتون', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Peigne vibreur pour olives'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'en', '16 L backpack sprayer', 'Pressure pump, adjustable lance, for small treatments', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Pulvérisateur à dos 16 L'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';
INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source)
SELECT p.id_produit, 'ar', 'رشاش ظهري 16 لتر', 'مضخة ضغط ورمح قابل للتعديل للمعالجات الصغيرة', 'valide', 'manuel', 'fr' FROM produit p WHERE p.nom = 'Pulvérisateur à dos 16 L'
ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite), statut = 'valide';

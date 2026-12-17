
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `photos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file` varchar(100) NOT NULL,
  `caption` varchar(150) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `photos` WRITE;
/*!40000 ALTER TABLE `photos` DISABLE KEYS */;
INSERT INTO `photos` VALUES (1,'gallery-1.jpg','','2026-12-16 21:47:52'),(2,'gallery-2.jpg','','2026-12-16 21:47:52'),(3,'gallery-3.jpg','','2026-12-16 21:47:52'),(4,'gallery-4.jpg','','2026-12-16 21:47:52'),(5,'gallery-6.jpg','','2026-12-16 21:47:52'),(6,'gallery-5.jpg','','2026-12-16 21:47:52'),(7,'gallery-7.jpg','','2026-12-16 21:47:52');
/*!40000 ALTER TABLE `photos` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `rsvps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rsvps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `phone` varchar(20) NOT NULL DEFAULT '',
  `attending` tinyint(4) NOT NULL,
  `guests` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `rsvps` WRITE;
/*!40000 ALTER TABLE `rsvps` DISABLE KEYS */;
/*!40000 ALTER TABLE `rsvps` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `wishes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wishes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `message` varchar(600) NOT NULL,
  `approved` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `wishes` WRITE;
/*!40000 ALTER TABLE `wishes` DISABLE KEYS */;
INSERT INTO `wishes` VALUES (1,'shyam','all the best brother',0,'2026-12-16 10:53:16');
/*!40000 ALTER TABLE `wishes` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `name` varchar(50) NOT NULL,
  `value` text NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('bride','Akarsha'),('bride_address','TK House, Naduvil, Vilakkannur, Kannur'),('bride_address_kn','ಟಿ.ಕೆ ಹೌಸ್, ನಡುವಿಲ್, ವಿಳಕ್ಕನ್ನೂರು, ಕಣ್ಣೂರು'),('bride_address_ml','ടി.കെ ഹൗസ്, നടുവിൽ, വിളക്കന്നൂർ, കണ്ണൂർ'),('bride_kn','ಆಕರ್ಷ'),('bride_ml','ആകർഷ'),('bride_parents','Mr. & Mrs. Aboobaker TM and Soujath AP'),('bride_parents_kn','ಅಬೂಬಕ್ಕರ್ ಟಿ.ಎಂ & ಸೌಜತ್ ಎ.ಪಿ'),('bride_parents_ml','അബൂബക്കർ ടി.എം & സൗജത്ത് എ.പി'),('bride_photo','bride-portrait.jpg'),('closing_note','All are welcome to our celebration'),('closing_sign','Mashu ❤ Akku'),('closing_text','We can\'t wait to celebrate with you'),('groom','Mahshook'),('groom_address','Vedikkunnu, Mangad, Kasaragod'),('groom_address_kn','ವೆಡಿಕ್ಕುನ್ನು, ಮಾಂಗಾಡ್, ಕಾಸರಗೋಡು'),('groom_address_ml','വെടിക്കുന്ന്, മാങ്ങാട്, കാസർകോട്'),('groom_kn','ಮಹ್ಶೂಕ್'),('groom_ml','മഹ്ഷൂഖ്'),('groom_parents','Mr. Kamaruddheen Kudroli'),('groom_parents_kn','ಕಮರುದ್ದೀನ್ ಕುದ್ರೋಳಿ'),('groom_parents_ml','കമറുദ്ദീൻ കുദ്രോളി'),('groom_photo','groom-portrait.jpg'),('hero_focus','bottom'),('hero_photo','hero-couple.jpg'),('intro','With hearts full of joy, we invite you to celebrate the beginning of our forever. Your presence and blessings will make our day complete.'),('map_link','https://share.google/q8gxObfOpcXui080d'),('map_place','Madeena Haddad Villa, Kasaragod'),('map_point','12.4626585, 75.0248557'),('reception_address','Vilakkannur, Kannur'),('reception_address_kn','ವಿಳಕ್ಕನ್ನೂರು, ಕಣ್ಣೂರು'),('reception_address_ml','വിളക്കന്നൂർ, കണ്ണൂർ'),('reception_date','2027-01-17'),('reception_place','Bride\'s House'),('reception_place_kn','ವಧುವಿನ ಮನೆ'),('reception_place_ml','വധുവിന്റെ വീട്'),('reception_schedule','4:00 PM | Reception\nTill 9:30 PM | Bridal Programs\n9:30 PM | Conclusion'),('reception_title','Bride Side Reception'),('reception_title_kn','ವಧುವಿನ ಮನೆಯ ಆರತಕ್ಷತೆ'),('reception_title_ml','വധൂഗൃഹത്തിലെ വിരുന്ന്'),('schedule','3:30 PM | Guest Arrival\n4:00 PM | Nikah (After Asr)\nAfter Nikah – 8:30 PM | Dinner\n8:31 – 9:15 PM | Programs, Bride & Groom Video and Photography\n9:30 PM | Conclusion'),('seal_left_photo','seal-right.jpg'),('seal_photo','seal-photo.jpg'),('seal_right_photo','seal-left.jpg'),('song','link'),('song_link','https://www.youtube.com/watch?v=kwjp52YYlwQ'),('story_photo','story.jpg'),('story_text','It all began with a simple Instagram follow during the days of COVID. What started as a casual chat slowly turned into something beautiful. Through countless conversations, laughter, and little moments, we got to know each other, understand each other, and eventually fell in love.\n\nSeven beautiful years of love, friendship, trust, and togetherness — a journey that began with a simple follow and grew into a forever kind of love.\n\nAnd now, we\'re ready to begin our next chapter, together. ❤️\n\n**From a simple follow to a lifetime of love.**'),('story_text_kn','ಕೋವಿಡ್ ದಿನಗಳಲ್ಲಿ ಒಂದು ಸರಳ ಇನ್‌ಸ್ಟಾಗ್ರಾಮ್ ಫಾಲೋನಿಂದ ಎಲ್ಲವೂ ಆರಂಭವಾಯಿತು. ಸಾಮಾನ್ಯ ಮಾತುಕತೆಯಾಗಿ ಶುರುವಾದದ್ದು ನಿಧಾನವಾಗಿ ಸುಂದರವಾದ ಬಾಂಧವ್ಯವಾಯಿತು. ಲೆಕ್ಕವಿಲ್ಲದಷ್ಟು ಮಾತುಗಳು, ನಗು ಮತ್ತು ಪುಟ್ಟ ಪುಟ್ಟ ಕ್ಷಣಗಳ ಮೂಲಕ ನಾವು ಒಬ್ಬರನ್ನೊಬ್ಬರು ಅರಿತೆವು, ಅರ್ಥಮಾಡಿಕೊಂಡೆವು, ಕೊನೆಗೆ ಪ್ರೀತಿಯಲ್ಲಿ ಬಿದ್ದೆವು.\n\nಪ್ರೀತಿ, ಸ್ನೇಹ, ನಂಬಿಕೆ ಮತ್ತು ಒಡನಾಟದ ಏಳು ಸುಂದರ ವರ್ಷಗಳು — ಒಂದು ಸರಳ ಫಾಲೋನಿಂದ ಆರಂಭವಾಗಿ ಶಾಶ್ವತ ಪ್ರೀತಿಯಾಗಿ ಬೆಳೆದ ಪಯಣ.\n\nಈಗ ನಾವು ಜೊತೆಯಾಗಿ ನಮ್ಮ ಮುಂದಿನ ಅಧ್ಯಾಯವನ್ನು ಆರಂಭಿಸಲು ಸಿದ್ಧರಾಗಿದ್ದೇವೆ. ❤️\n\n**ಒಂದು ಸರಳ ಫಾಲೋನಿಂದ ಜೀವನಪೂರ್ತಿಯ ಪ್ರೀತಿಯವರೆಗೆ.**'),('story_text_ml','കോവിഡ് കാലത്തെ ഒരു ചെറിയ ഇൻസ്റ്റഗ്രാം ഫോളോയിൽ നിന്നായിരുന്നു എല്ലാത്തിന്റെയും തുടക്കം. വെറുമൊരു സംസാരമായി തുടങ്ങിയത് പതിയെ മനോഹരമായ ഒന്നായി മാറി. എണ്ണമറ്റ സംഭാഷണങ്ങളിലൂടെയും ചിരികളിലൂടെയും കൊച്ചുകൊച്ചു നിമിഷങ്ങളിലൂടെയും ഞങ്ങൾ പരസ്പരം അറിഞ്ഞു, മനസ്സിലാക്കി, ഒടുവിൽ പ്രണയത്തിലായി.\n\nപ്രണയവും സൗഹൃദവും വിശ്വാസവും ഒരുമയും നിറഞ്ഞ മനോഹരമായ ഏഴ് വർഷങ്ങൾ — ഒരു ഫോളോയിൽ തുടങ്ങി, എന്നെന്നേക്കുമുള്ള സ്നേഹമായി വളർന്ന യാത്ര.\n\nഇനി ഞങ്ങൾ ഒരുമിച്ച്, ജീവിതത്തിലെ പുതിയ അധ്യായത്തിലേക്ക്. ❤️\n\n**ഒരു ഫോളോയിൽ നിന്ന് ഒരു ജീവിതകാലത്തെ പ്രണയത്തിലേക്ക്.**'),('tagline','Request the pleasure of your company'),('top_line','Together with our families'),('venue_address','Haddad Nagar, Aramanganam Road, Mangad, Kasaragod'),('venue_address_kn','ಹದ್ದಾದ್ ನಗರ, ಅರಮಂಗಾನಂ ರಸ್ತೆ, ಮಾಂಗಾಡ್, ಕಾಸರಗೋಡು'),('venue_address_ml','ഹദ്ദാദ് നഗർ, അരമങ്ങാനം റോഡ്, മാങ്ങാട്, കാസർകോട്'),('venue_name','MH Villa Convention Center'),('venue_name_kn','ಎಂ.ಎಚ್ ವಿಲ್ಲಾ ಕನ್ವೆನ್ಷನ್ ಸೆಂಟರ್'),('venue_name_ml','എം.എച്ച് വില്ല കൺവെൻഷൻ സെന്റർ'),('venue_photo','venue.jpg'),('wedding_date','2027-01-16'),('wedding_time','16:00');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


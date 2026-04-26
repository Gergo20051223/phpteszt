-- phpMyAdmin SQL Dump
-- version 5.1.1deb5ubuntu1
-- https://www.phpmyadmin.net/
--
-- Gép: localhost:3306
-- Létrehozás ideje: 2024. Ápr 04. 08:51
-- Kiszolgáló verziója: 8.0.36-0ubuntu0.22.04.1
-- PHP verzió: 8.1.2-1ubuntu2.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Adatbázis: `phpgyakorlat`
--
CREATE DATABASE IF NOT EXISTS `phpgyakorlat` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_hungarian_ci;
USE `phpgyakorlat`;

-- --------------------------------------------------------

--
-- Tábla szerkezet ehhez a táblához `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `vezeteknev` varchar(255) COLLATE utf8mb4_hungarian_ci DEFAULT NULL,
  `keresztnev` varchar(255) COLLATE utf8mb4_hungarian_ci DEFAULT NULL,
  `felhasznalonev` varchar(64) COLLATE utf8mb4_hungarian_ci DEFAULT NULL,
  `email` varchar(128) COLLATE utf8mb4_hungarian_ci DEFAULT NULL,
  `jelszo` varchar(128) COLLATE utf8mb4_hungarian_ci DEFAULT NULL,
  `szuldatum` year DEFAULT NULL,
  `neme` varchar(12) COLLATE utf8mb4_hungarian_ci DEFAULT NULL,
  `leiras` text COLLATE utf8mb4_hungarian_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

--
-- A tábla adatainak kiíratása `users`
--

INSERT INTO `users` (`id`, `vezeteknev`, `keresztnev`, `felhasznalonev`, `email`, `jelszo`, `szuldatum`, `neme`, `leiras`, `created_at`) VALUES
(1, 'Quis debitis delenit', 'Aut culpa est sit e', 'Consectetur ut est q', 'vocefasy@mailinator.com', 'Pa$$w0rd!', 1945, 'Férfi', 'Non sint reiciendis', '2024-03-28 09:16:58'),
(2, 'Sint repudiandae mag', 'Enim omnis fugit mi', 'Distinctio Aut ex v', 'vidocex@mailinator.com', 'a1af786eb6bb8245de9fff8c84b5376e073e8e937bcb9d92adfaea309675abb2', 2016, 'Nő', 'Quaerat non sunt vit', '2024-03-28 09:34:26'),
(3, 'Exercitationem animi', 'Cupidatat dolor rati', 'Sapiente quibusdam l', 'ketal@mailinator.com', 'a1af786eb6bb8245de9fff8c84b5376e073e8e937bcb9d92adfaea309675abb2', 1955, 'Nő', 'Ut impedit aperiam ', '2024-03-28 09:44:32'),
(4, 'Losonczi', 'Péter', 'zrd9ol', 'losonczi.peter@nye.hu', '58986632a785d4dec6bcc85f606dc96d8ac03ddab4ff2e0b297a41cccaa75105', 1925, 'Férfi', 'Teszt', '2024-04-04 08:31:50');

--
-- Indexek a kiírt táblákhoz
--

--
-- A tábla indexei `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- A kiírt táblák AUTO_INCREMENT értéke
--

--
-- AUTO_INCREMENT a táblához `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

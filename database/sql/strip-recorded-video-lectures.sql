-- Optional phpMyAdmin one-shot (MySQL 5.7+/8+ with JSON).
-- Removes exact bullet "Recorded video lectures" from course_fees.package_feature.
-- Run repeatedly if a package had the line more than once (rare).

UPDATE course_fees
SET package_feature = JSON_REMOVE(
    package_feature,
    JSON_UNQUOTE(JSON_SEARCH(package_feature, 'one', 'Recorded video lectures'))
)
WHERE package_feature IS NOT NULL
  AND JSON_SEARCH(package_feature, 'one', 'Recorded video lectures') IS NOT NULL;

-- MySQL 8.4. Back up the database and stop application writes before running.
-- After success, set HTML_CONTENT_ENCODED=true and clear Laravel's config cache.
-- This script deliberately refuses a second run.
CREATE TABLE IF NOT EXISTS `html_content_migrations` (
    `version` varchar(191) NOT NULL PRIMARY KEY,
    `applied_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

DROP PROCEDURE IF EXISTS `learn_laravel_encode_html_content_v1`;
DELIMITER $$
CREATE PROCEDURE `learn_laravel_encode_html_content_v1`()
BEGIN
    DECLARE finished BOOLEAN DEFAULT FALSE;
    DECLARE table_name_value VARCHAR(64);
    DECLARE column_name_value VARCHAR(64);
    DECLARE type_value VARCHAR(64);
    DECLARE nullable_value VARCHAR(3);
    DECLARE collation_value VARCHAR(64);
    DECLARE default_value TEXT;
    DECLARE comment_value TEXT;
    DECLARE fields CURSOR FOR
        SELECT f.table_name, f.column_name, c.data_type, c.is_nullable,
               c.collation_name, c.column_default, c.column_comment
        FROM `html_content_fields_v1` AS f
        JOIN information_schema.columns AS c
          ON c.table_schema = DATABASE()
         AND c.table_name = f.table_name AND c.column_name = f.column_name
        ORDER BY f.table_name, f.column_name;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET finished = TRUE;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        DROP TEMPORARY TABLE IF EXISTS `html_content_fields_v1`;
        RESIGNAL;
    END;

    IF EXISTS (SELECT 1 FROM `html_content_migrations` WHERE `version` = 'v1') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'HTML content migration v1 has already run';
    END IF;

    DROP TEMPORARY TABLE IF EXISTS `html_content_fields_v1`;
    CREATE TEMPORARY TABLE `html_content_fields_v1` (
        `table_name` VARCHAR(64) NOT NULL,
        `column_name` VARCHAR(64) NOT NULL,
        PRIMARY KEY (`table_name`, `column_name`)
    );
    INSERT INTO `html_content_fields_v1` VALUES
        ('categories', 'description'),
        ('comments', 'content'),
        ('contacts', 'content'),
        ('location_translations', 'body'),
        ('orders', 'note'),
        ('pages', 'page_intro'), ('pages', 'page_full'),
        ('posts', 'post_intro'), ('posts', 'post_full'),
        ('posts_category', 'description'),
        ('posts_medias_info', 'description'),
        ('posts_tags', 'description'),
        ('product_comments', 'content'),
        ('products', 'description'), ('products', 'short_description'),
        ('products', 'meta_description'),
        ('province_translations', 'body'),
        ('sliders', 'slider_content'),
        ('website_info', 'company_copyright'), ('website_info', 'about_privacy'),
        ('website_info', 'about_terms');

    IF EXISTS (
        SELECT 1 FROM `html_content_fields_v1` AS f
        LEFT JOIN information_schema.columns AS c
          ON c.table_schema = DATABASE()
         AND c.table_name = f.table_name AND c.column_name = f.column_name
        WHERE c.column_name IS NULL
           OR c.data_type NOT IN ('varchar', 'tinytext', 'text', 'mediumtext', 'longtext')
           OR c.column_default IS NOT NULL
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A content column is missing, unsupported, or has a non-null default';
    END IF;
    IF EXISTS (
        SELECT 1 FROM `html_content_fields_v1` AS f
        JOIN information_schema.tables AS t
          ON t.table_schema = DATABASE() AND t.table_name = f.table_name
        WHERE t.engine <> 'InnoDB'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Content tables must use InnoDB for transactional conversion';
    END IF;
    IF FIND_IN_SET('NO_BACKSLASH_ESCAPES', @@SESSION.sql_mode) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Disable NO_BACKSLASH_ESCAPES for this migration session';
    END IF;

    -- Encoding can expand values. Preserve each column's charset, collation,
    -- nullability and comment while widening to LONGTEXT.
    OPEN fields;
    widen_loop: LOOP
        FETCH fields INTO table_name_value, column_name_value, type_value,
            nullable_value, collation_value, default_value, comment_value;
        IF finished THEN LEAVE widen_loop; END IF;
        IF type_value <> 'longtext' THEN
            SET @html_content_sql = CONCAT(
                'ALTER TABLE `', table_name_value, '` MODIFY COLUMN `', column_name_value,
                '` LONGTEXT CHARACTER SET `', SUBSTRING_INDEX(collation_value, '_', 1),
                '` COLLATE `', collation_value, '` ',
                IF(nullable_value = 'YES', 'NULL', 'NOT NULL'),
                ' COMMENT ', QUOTE(comment_value)
            );
            PREPARE html_content_statement FROM @html_content_sql;
            EXECUTE html_content_statement;
            DEALLOCATE PREPARE html_content_statement;
        END IF;
    END LOOP;
    CLOSE fields;

    START TRANSACTION;
    INSERT INTO `html_content_migrations` (`version`) VALUES ('v1');
    SET finished = FALSE;
    OPEN fields;
    encode_loop: LOOP
        FETCH fields INTO table_name_value, column_name_value, type_value,
            nullable_value, collation_value, default_value, comment_value;
        IF finished THEN LEAVE encode_loop; END IF;
        SET @html_content_sql = CONCAT(
            'UPDATE `', table_name_value, '` SET `', column_name_value, '` = ',
            'REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(`', column_name_value,
            '`, CHAR(38), ''&amp;''), CHAR(60), ''&lt;''), CHAR(62), ''&gt;''), ',
            'CHAR(34), ''&quot;''), CHAR(39), ''&apos;'') ',
            'WHERE `', column_name_value, '` IS NOT NULL'
        );
        PREPARE html_content_statement FROM @html_content_sql;
        EXECUTE html_content_statement;
        DEALLOCATE PREPARE html_content_statement;
    END LOOP;
    CLOSE fields;
    COMMIT;
    DROP TEMPORARY TABLE `html_content_fields_v1`;
END$$
DELIMITER ;
CALL `learn_laravel_encode_html_content_v1`();
DROP PROCEDURE `learn_laravel_encode_html_content_v1`;

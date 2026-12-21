<?php

declare(strict_types=1);

// What CompiledSqlCases::outcomes() compiled to and sent when it was recorded;
// CompiledSqlTest holds the builder to it byte for byte.

return 
array (
  'by id, mysql' => 
  array (
    'select' => 
    array (
      0 => 'SELECT * FROM `world` WHERE `id` = ?',
      1 => 
      array (
        0 => 7,
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'query',
        1 => 'SELECT * FROM `world` WHERE `id` = 7 LIMIT 1',
        2 => 
        array (
        ),
      ),
      1 => 
      array (
        0 => 'query',
        1 => 'SELECT * FROM `world` WHERE `id` = 7',
        2 => 
        array (
        ),
      ),
      2 => 
      array (
        0 => 'query',
        1 => 'SELECT COUNT(*) AS aggregate FROM `world` WHERE `id` = 7',
        2 => 
        array (
        ),
      ),
      3 => 
      array (
        0 => 'query',
        1 => 'SELECT CASE WHEN EXISTS (SELECT * FROM `world` WHERE `id` = 7) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'SELECT * FROM `world` WHERE `id` = ?',
      1 => 
      array (
        0 => 7,
      ),
    ),
  ),
  'by id, postgres' => 
  array (
    'select' => 
    array (
      0 => 'SELECT * FROM "world" WHERE "id" = ?',
      1 => 
      array (
        0 => 7,
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'query',
        1 => 'SELECT * FROM "world" WHERE "id" = 7 LIMIT 1',
        2 => 
        array (
        ),
      ),
      1 => 
      array (
        0 => 'query',
        1 => 'SELECT * FROM "world" WHERE "id" = 7',
        2 => 
        array (
        ),
      ),
      2 => 
      array (
        0 => 'query',
        1 => 'SELECT COUNT(*) AS aggregate FROM "world" WHERE "id" = 7',
        2 => 
        array (
        ),
      ),
      3 => 
      array (
        0 => 'query',
        1 => 'SELECT CASE WHEN EXISTS (SELECT * FROM "world" WHERE "id" = 7) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'SELECT * FROM "world" WHERE "id" = ?',
      1 => 
      array (
        0 => 7,
      ),
    ),
  ),
  'columns, order, limit, offset, mysql' => 
  array (
    'select' => 
    array (
      0 => 'SELECT `id`, `u`.`name`, `orders`.* FROM `users` AS `u` WHERE `status` = ? OR `age` >= ? AND `deleted_at` IS NULL ORDER BY `name` DESC LIMIT 10 OFFSET 20',
      1 => 
      array (
        0 => 'active',
        1 => 18,
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => 'SELECT `id`, `u`.`name`, `orders`.* FROM `users` AS `u` WHERE `status` = ? OR `age` >= ? AND `deleted_at` IS NULL ORDER BY `name` DESC LIMIT 1 OFFSET 20',
        2 => 
        array (
          0 => 'active',
          1 => 18,
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => 'SELECT `id`, `u`.`name`, `orders`.* FROM `users` AS `u` WHERE `status` = ? OR `age` >= ? AND `deleted_at` IS NULL ORDER BY `name` DESC LIMIT 10 OFFSET 20',
        2 => 
        array (
          0 => 'active',
          1 => 18,
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'SELECT COUNT(*) AS aggregate FROM `users` AS `u` WHERE `status` = ? OR `age` >= ? AND `deleted_at` IS NULL',
        2 => 
        array (
          0 => 'active',
          1 => 18,
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'SELECT CASE WHEN EXISTS (SELECT `id`, `u`.`name`, `orders`.* FROM `users` AS `u` WHERE `status` = ? OR `age` >= ? AND `deleted_at` IS NULL ORDER BY `name` DESC LIMIT 10 OFFSET 20) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => 'active',
          1 => 18,
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'SELECT `id`, `u`.`name`, `orders`.* FROM `users` AS `u` WHERE `status` = ? OR `age` >= ? AND `deleted_at` IS NULL ORDER BY `name` DESC LIMIT 10 OFFSET 20',
      1 => 
      array (
        0 => 'active',
        1 => 18,
      ),
    ),
  ),
  'columns, order, limit, offset, postgres' => 
  array (
    'select' => 
    array (
      0 => 'SELECT "id", "u"."name", "orders".* FROM "users" AS "u" WHERE "status" = ? OR "age" >= ? AND "deleted_at" IS NULL ORDER BY "name" DESC LIMIT 10 OFFSET 20',
      1 => 
      array (
        0 => 'active',
        1 => 18,
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => 'SELECT "id", "u"."name", "orders".* FROM "users" AS "u" WHERE "status" = ? OR "age" >= ? AND "deleted_at" IS NULL ORDER BY "name" DESC LIMIT 1 OFFSET 20',
        2 => 
        array (
          0 => 'active',
          1 => 18,
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => 'SELECT "id", "u"."name", "orders".* FROM "users" AS "u" WHERE "status" = ? OR "age" >= ? AND "deleted_at" IS NULL ORDER BY "name" DESC LIMIT 10 OFFSET 20',
        2 => 
        array (
          0 => 'active',
          1 => 18,
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'SELECT COUNT(*) AS aggregate FROM "users" AS "u" WHERE "status" = ? OR "age" >= ? AND "deleted_at" IS NULL',
        2 => 
        array (
          0 => 'active',
          1 => 18,
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'SELECT CASE WHEN EXISTS (SELECT "id", "u"."name", "orders".* FROM "users" AS "u" WHERE "status" = ? OR "age" >= ? AND "deleted_at" IS NULL ORDER BY "name" DESC LIMIT 10 OFFSET 20) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => 'active',
          1 => 18,
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'SELECT "id", "u"."name", "orders".* FROM "users" AS "u" WHERE "status" = ? OR "age" >= ? AND "deleted_at" IS NULL ORDER BY "name" DESC LIMIT 10 OFFSET 20',
      1 => 
      array (
        0 => 'active',
        1 => 18,
      ),
    ),
  ),
  'grouped with having, mysql' => 
  array (
    'select' => 
    array (
      0 => 'SELECT `customer_id`, SUM(total) AS total FROM `orders` WHERE `state` LIKE ? GROUP BY `customer_id` HAVING `customer_id` > ? OR SUM(total) > 100',
      1 => 
      array (
        0 => 'paid%',
        1 => 3,
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => 'SELECT `customer_id`, SUM(total) AS total FROM `orders` WHERE `state` LIKE ? GROUP BY `customer_id` HAVING `customer_id` > ? OR SUM(total) > 100 LIMIT 1',
        2 => 
        array (
          0 => 'paid%',
          1 => 3,
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => 'SELECT `customer_id`, SUM(total) AS total FROM `orders` WHERE `state` LIKE ? GROUP BY `customer_id` HAVING `customer_id` > ? OR SUM(total) > 100',
        2 => 
        array (
          0 => 'paid%',
          1 => 3,
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'SELECT COUNT(*) AS aggregate FROM (SELECT `customer_id`, SUM(total) AS total FROM `orders` WHERE `state` LIKE ? GROUP BY `customer_id` HAVING `customer_id` > ? OR SUM(total) > 100) AS aggregate_source',
        2 => 
        array (
          0 => 'paid%',
          1 => 3,
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'SELECT CASE WHEN EXISTS (SELECT `customer_id`, SUM(total) AS total FROM `orders` WHERE `state` LIKE ? GROUP BY `customer_id` HAVING `customer_id` > ? OR SUM(total) > 100) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => 'paid%',
          1 => 3,
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'SELECT `customer_id`, SUM(total) AS total FROM `orders` WHERE `state` LIKE ? GROUP BY `customer_id` HAVING `customer_id` > ? OR SUM(total) > 100',
      1 => 
      array (
        0 => 'paid%',
        1 => 3,
      ),
    ),
  ),
  'grouped with having, postgres' => 
  array (
    'select' => 
    array (
      0 => 'SELECT "customer_id", SUM(total) AS total FROM "orders" WHERE "state" LIKE ? GROUP BY "customer_id" HAVING "customer_id" > ? OR SUM(total) > 100',
      1 => 
      array (
        0 => 'paid%',
        1 => 3,
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => 'SELECT "customer_id", SUM(total) AS total FROM "orders" WHERE "state" LIKE ? GROUP BY "customer_id" HAVING "customer_id" > ? OR SUM(total) > 100 LIMIT 1',
        2 => 
        array (
          0 => 'paid%',
          1 => 3,
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => 'SELECT "customer_id", SUM(total) AS total FROM "orders" WHERE "state" LIKE ? GROUP BY "customer_id" HAVING "customer_id" > ? OR SUM(total) > 100',
        2 => 
        array (
          0 => 'paid%',
          1 => 3,
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'SELECT COUNT(*) AS aggregate FROM (SELECT "customer_id", SUM(total) AS total FROM "orders" WHERE "state" LIKE ? GROUP BY "customer_id" HAVING "customer_id" > ? OR SUM(total) > 100) AS aggregate_source',
        2 => 
        array (
          0 => 'paid%',
          1 => 3,
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'SELECT CASE WHEN EXISTS (SELECT "customer_id", SUM(total) AS total FROM "orders" WHERE "state" LIKE ? GROUP BY "customer_id" HAVING "customer_id" > ? OR SUM(total) > 100) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => 'paid%',
          1 => 3,
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'SELECT "customer_id", SUM(total) AS total FROM "orders" WHERE "state" LIKE ? GROUP BY "customer_id" HAVING "customer_id" > ? OR SUM(total) > 100',
      1 => 
      array (
        0 => 'paid%',
        1 => 3,
      ),
    ),
  ),
  'with a cte, mysql' => 
  array (
    'select' => 
    array (
      0 => 'WITH `recent` AS (SELECT * FROM `orders` WHERE `created` > ?) SELECT * FROM `recent` WHERE `id` IN (?, ?, ?)',
      1 => 
      array (
        0 => '2026-01-01',
        1 => 1,
        2 => 2,
        3 => 3,
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => 'WITH `recent` AS (SELECT * FROM `orders` WHERE `created` > ?) SELECT * FROM `recent` WHERE `id` IN (?, ?, ?) LIMIT 1',
        2 => 
        array (
          0 => '2026-01-01',
          1 => 1,
          2 => 2,
          3 => 3,
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => 'WITH `recent` AS (SELECT * FROM `orders` WHERE `created` > ?) SELECT * FROM `recent` WHERE `id` IN (?, ?, ?)',
        2 => 
        array (
          0 => '2026-01-01',
          1 => 1,
          2 => 2,
          3 => 3,
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'WITH `recent` AS (SELECT * FROM `orders` WHERE `created` > ?) SELECT COUNT(*) AS aggregate FROM `recent` WHERE `id` IN (?, ?, ?)',
        2 => 
        array (
          0 => '2026-01-01',
          1 => 1,
          2 => 2,
          3 => 3,
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'WITH `recent` AS (SELECT * FROM `orders` WHERE `created` > ?) SELECT CASE WHEN EXISTS (SELECT * FROM `recent` WHERE `id` IN (?, ?, ?)) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => '2026-01-01',
          1 => 1,
          2 => 2,
          3 => 3,
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'WITH `recent` AS (SELECT * FROM `orders` WHERE `created` > ?) SELECT * FROM `recent` WHERE `id` IN (?, ?, ?)',
      1 => 
      array (
        0 => '2026-01-01',
        1 => 1,
        2 => 2,
        3 => 3,
      ),
    ),
  ),
  'with a cte, postgres' => 
  array (
    'select' => 
    array (
      0 => 'WITH "recent" AS (SELECT * FROM "orders" WHERE "created" > ?) SELECT * FROM "recent" WHERE "id" IN (?, ?, ?)',
      1 => 
      array (
        0 => '2026-01-01',
        1 => 1,
        2 => 2,
        3 => 3,
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => 'WITH "recent" AS (SELECT * FROM "orders" WHERE "created" > ?) SELECT * FROM "recent" WHERE "id" IN (?, ?, ?) LIMIT 1',
        2 => 
        array (
          0 => '2026-01-01',
          1 => 1,
          2 => 2,
          3 => 3,
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => 'WITH "recent" AS (SELECT * FROM "orders" WHERE "created" > ?) SELECT * FROM "recent" WHERE "id" IN (?, ?, ?)',
        2 => 
        array (
          0 => '2026-01-01',
          1 => 1,
          2 => 2,
          3 => 3,
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'WITH "recent" AS (SELECT * FROM "orders" WHERE "created" > ?) SELECT COUNT(*) AS aggregate FROM "recent" WHERE "id" IN (?, ?, ?)',
        2 => 
        array (
          0 => '2026-01-01',
          1 => 1,
          2 => 2,
          3 => 3,
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'WITH "recent" AS (SELECT * FROM "orders" WHERE "created" > ?) SELECT CASE WHEN EXISTS (SELECT * FROM "recent" WHERE "id" IN (?, ?, ?)) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => '2026-01-01',
          1 => 1,
          2 => 2,
          3 => 3,
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'WITH "recent" AS (SELECT * FROM "orders" WHERE "created" > ?) SELECT * FROM "recent" WHERE "id" IN (?, ?, ?)',
      1 => 
      array (
        0 => '2026-01-01',
        1 => 1,
        2 => 2,
        3 => 3,
      ),
    ),
  ),
  'joins and groups, mysql' => 
  array (
    'select' => 
    array (
      0 => 'SELECT * FROM `articles` AS `a` INNER JOIN `users` ON `users`.`id` = `a`.`author_id` LEFT JOIN `tags` AS `t` ON `tags`.`article_id` = `a`.`id` WHERE (`a`.`state` = ? OR `a`.`pinned` = ?) AND 1 = 1 AND `a`.`score` BETWEEN ? AND ?',
      1 => 
      array (
        0 => 'live',
        1 => true,
        2 => 1.5,
        3 => 9,
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => 'SELECT * FROM `articles` AS `a` INNER JOIN `users` ON `users`.`id` = `a`.`author_id` LEFT JOIN `tags` AS `t` ON `tags`.`article_id` = `a`.`id` WHERE (`a`.`state` = ? OR `a`.`pinned` = ?) AND 1 = 1 AND `a`.`score` BETWEEN ? AND ? LIMIT 1',
        2 => 
        array (
          0 => 'live',
          1 => true,
          2 => 1.5,
          3 => 9,
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => 'SELECT * FROM `articles` AS `a` INNER JOIN `users` ON `users`.`id` = `a`.`author_id` LEFT JOIN `tags` AS `t` ON `tags`.`article_id` = `a`.`id` WHERE (`a`.`state` = ? OR `a`.`pinned` = ?) AND 1 = 1 AND `a`.`score` BETWEEN ? AND ?',
        2 => 
        array (
          0 => 'live',
          1 => true,
          2 => 1.5,
          3 => 9,
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'SELECT COUNT(*) AS aggregate FROM `articles` AS `a` INNER JOIN `users` ON `users`.`id` = `a`.`author_id` LEFT JOIN `tags` AS `t` ON `tags`.`article_id` = `a`.`id` WHERE (`a`.`state` = ? OR `a`.`pinned` = ?) AND 1 = 1 AND `a`.`score` BETWEEN ? AND ?',
        2 => 
        array (
          0 => 'live',
          1 => true,
          2 => 1.5,
          3 => 9,
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'SELECT CASE WHEN EXISTS (SELECT * FROM `articles` AS `a` INNER JOIN `users` ON `users`.`id` = `a`.`author_id` LEFT JOIN `tags` AS `t` ON `tags`.`article_id` = `a`.`id` WHERE (`a`.`state` = ? OR `a`.`pinned` = ?) AND 1 = 1 AND `a`.`score` BETWEEN ? AND ?) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => 'live',
          1 => true,
          2 => 1.5,
          3 => 9,
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'SELECT * FROM `articles` AS `a` INNER JOIN `users` ON `users`.`id` = `a`.`author_id` LEFT JOIN `tags` AS `t` ON `tags`.`article_id` = `a`.`id` WHERE (`a`.`state` = ? OR `a`.`pinned` = ?) AND 1 = 1 AND `a`.`score` BETWEEN ? AND ?',
      1 => 
      array (
        0 => 'live',
        1 => true,
        2 => 1.5,
        3 => 9,
      ),
    ),
  ),
  'joins and groups, postgres' => 
  array (
    'select' => 
    array (
      0 => 'SELECT * FROM "articles" AS "a" INNER JOIN "users" ON "users"."id" = "a"."author_id" LEFT JOIN "tags" AS "t" ON "tags"."article_id" = "a"."id" WHERE ("a"."state" = ? OR "a"."pinned" = ?) AND 1 = 1 AND "a"."score" BETWEEN ? AND ?',
      1 => 
      array (
        0 => 'live',
        1 => true,
        2 => 1.5,
        3 => 9,
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => 'SELECT * FROM "articles" AS "a" INNER JOIN "users" ON "users"."id" = "a"."author_id" LEFT JOIN "tags" AS "t" ON "tags"."article_id" = "a"."id" WHERE ("a"."state" = ? OR "a"."pinned" = ?) AND 1 = 1 AND "a"."score" BETWEEN ? AND ? LIMIT 1',
        2 => 
        array (
          0 => 'live',
          1 => true,
          2 => 1.5,
          3 => 9,
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => 'SELECT * FROM "articles" AS "a" INNER JOIN "users" ON "users"."id" = "a"."author_id" LEFT JOIN "tags" AS "t" ON "tags"."article_id" = "a"."id" WHERE ("a"."state" = ? OR "a"."pinned" = ?) AND 1 = 1 AND "a"."score" BETWEEN ? AND ?',
        2 => 
        array (
          0 => 'live',
          1 => true,
          2 => 1.5,
          3 => 9,
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'SELECT COUNT(*) AS aggregate FROM "articles" AS "a" INNER JOIN "users" ON "users"."id" = "a"."author_id" LEFT JOIN "tags" AS "t" ON "tags"."article_id" = "a"."id" WHERE ("a"."state" = ? OR "a"."pinned" = ?) AND 1 = 1 AND "a"."score" BETWEEN ? AND ?',
        2 => 
        array (
          0 => 'live',
          1 => true,
          2 => 1.5,
          3 => 9,
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'SELECT CASE WHEN EXISTS (SELECT * FROM "articles" AS "a" INNER JOIN "users" ON "users"."id" = "a"."author_id" LEFT JOIN "tags" AS "t" ON "tags"."article_id" = "a"."id" WHERE ("a"."state" = ? OR "a"."pinned" = ?) AND 1 = 1 AND "a"."score" BETWEEN ? AND ?) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => 'live',
          1 => true,
          2 => 1.5,
          3 => 9,
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'SELECT * FROM "articles" AS "a" INNER JOIN "users" ON "users"."id" = "a"."author_id" LEFT JOIN "tags" AS "t" ON "tags"."article_id" = "a"."id" WHERE ("a"."state" = ? OR "a"."pinned" = ?) AND 1 = 1 AND "a"."score" BETWEEN ? AND ?',
      1 => 
      array (
        0 => 'live',
        1 => true,
        2 => 1.5,
        3 => 9,
      ),
    ),
  ),
  'a union, mysql' => 
  array (
    'select' => 
    array (
      0 => '(SELECT * FROM `a` WHERE `x` <> ?) UNION ALL (SELECT * FROM `b` WHERE `y` != ?) ORDER BY `x` ASC',
      1 => 
      array (
        0 => 1,
        1 => 'z',
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => '(SELECT * FROM `a` WHERE `x` <> ?) UNION ALL (SELECT * FROM `b` WHERE `y` != ?) ORDER BY `x` ASC LIMIT 1',
        2 => 
        array (
          0 => 1,
          1 => 'z',
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => '(SELECT * FROM `a` WHERE `x` <> ?) UNION ALL (SELECT * FROM `b` WHERE `y` != ?) ORDER BY `x` ASC',
        2 => 
        array (
          0 => 1,
          1 => 'z',
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'SELECT COUNT(*) AS aggregate FROM ((SELECT * FROM `a` WHERE `x` <> ?) UNION ALL (SELECT * FROM `b` WHERE `y` != ?)) AS aggregate_source',
        2 => 
        array (
          0 => 1,
          1 => 'z',
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'SELECT CASE WHEN EXISTS ((SELECT * FROM `a` WHERE `x` <> ?) UNION ALL (SELECT * FROM `b` WHERE `y` != ?) ORDER BY `x` ASC) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => 1,
          1 => 'z',
        ),
      ),
    ),
    'after' => 
    array (
      0 => '(SELECT * FROM `a` WHERE `x` <> ?) UNION ALL (SELECT * FROM `b` WHERE `y` != ?) ORDER BY `x` ASC',
      1 => 
      array (
        0 => 1,
        1 => 'z',
      ),
    ),
  ),
  'a union, postgres' => 
  array (
    'select' => 
    array (
      0 => '(SELECT * FROM "a" WHERE "x" <> ?) UNION ALL (SELECT * FROM "b" WHERE "y" != ?) ORDER BY "x" ASC',
      1 => 
      array (
        0 => 1,
        1 => 'z',
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => '(SELECT * FROM "a" WHERE "x" <> ?) UNION ALL (SELECT * FROM "b" WHERE "y" != ?) ORDER BY "x" ASC LIMIT 1',
        2 => 
        array (
          0 => 1,
          1 => 'z',
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => '(SELECT * FROM "a" WHERE "x" <> ?) UNION ALL (SELECT * FROM "b" WHERE "y" != ?) ORDER BY "x" ASC',
        2 => 
        array (
          0 => 1,
          1 => 'z',
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'SELECT COUNT(*) AS aggregate FROM ((SELECT * FROM "a" WHERE "x" <> ?) UNION ALL (SELECT * FROM "b" WHERE "y" != ?)) AS aggregate_source',
        2 => 
        array (
          0 => 1,
          1 => 'z',
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'SELECT CASE WHEN EXISTS ((SELECT * FROM "a" WHERE "x" <> ?) UNION ALL (SELECT * FROM "b" WHERE "y" != ?) ORDER BY "x" ASC) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => 1,
          1 => 'z',
        ),
      ),
    ),
    'after' => 
    array (
      0 => '(SELECT * FROM "a" WHERE "x" <> ?) UNION ALL (SELECT * FROM "b" WHERE "y" != ?) ORDER BY "x" ASC',
      1 => 
      array (
        0 => 1,
        1 => 'z',
      ),
    ),
  ),
  'a raw question mark, mysql' => 
  array (
    'select' => 
    array (
      0 => 'SELECT * FROM `docs` WHERE meta ?? ?',
      1 => 
      array (
        0 => 'key',
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => 'SELECT * FROM `docs` WHERE meta ?? ? LIMIT 1',
        2 => 
        array (
          0 => 'key',
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => 'SELECT * FROM `docs` WHERE meta ?? ?',
        2 => 
        array (
          0 => 'key',
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'SELECT COUNT(*) AS aggregate FROM `docs` WHERE meta ?? ?',
        2 => 
        array (
          0 => 'key',
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'SELECT CASE WHEN EXISTS (SELECT * FROM `docs` WHERE meta ?? ?) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => 'key',
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'SELECT * FROM `docs` WHERE meta ?? ?',
      1 => 
      array (
        0 => 'key',
      ),
    ),
  ),
  'a raw question mark, postgres' => 
  array (
    'select' => 
    array (
      0 => 'SELECT * FROM "docs" WHERE meta ?? ?',
      1 => 
      array (
        0 => 'key',
      ),
    ),
    'calls' => 
    array (
      0 => 
      array (
        0 => 'execute',
        1 => 'SELECT * FROM "docs" WHERE meta ?? ? LIMIT 1',
        2 => 
        array (
          0 => 'key',
        ),
      ),
      1 => 
      array (
        0 => 'execute',
        1 => 'SELECT * FROM "docs" WHERE meta ?? ?',
        2 => 
        array (
          0 => 'key',
        ),
      ),
      2 => 
      array (
        0 => 'execute',
        1 => 'SELECT COUNT(*) AS aggregate FROM "docs" WHERE meta ?? ?',
        2 => 
        array (
          0 => 'key',
        ),
      ),
      3 => 
      array (
        0 => 'execute',
        1 => 'SELECT CASE WHEN EXISTS (SELECT * FROM "docs" WHERE meta ?? ?) THEN 1 ELSE 0 END AS aggregate',
        2 => 
        array (
          0 => 'key',
        ),
      ),
    ),
    'after' => 
    array (
      0 => 'SELECT * FROM "docs" WHERE meta ?? ?',
      1 => 
      array (
        0 => 'key',
      ),
    ),
  ),
);

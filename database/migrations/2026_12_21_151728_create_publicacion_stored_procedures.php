
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Obtener publicaciones cercanas.
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicaciones_cercanas");

        DB::unprepared("
            CREATE PROCEDURE obtener_publicaciones_cercanas(
                IN p_lat DECIMAL(10,8),
                IN p_lng DECIMAL(11,8)
            )
            BEGIN
                SELECT
                    id,
                    Nombre,
                    Descripcion,
                    location_lat,
                    location_lng,
                    calcular_distancia(p_lat, p_lng, location_lat, location_lng) AS distancia_km
                FROM publicacions
                WHERE location_lat IS NOT NULL
                AND location_lng IS NOT NULL
                HAVING distancia_km <= 50
                ORDER BY distancia_km ASC;
            END
        ");

        // 2. Obtener publicaciones cercanas con filtros.
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicaciones_cercanas_filtradas");

        DB::unprepared("
            CREATE PROCEDURE obtener_publicaciones_cercanas_filtradas(
                IN p_q VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_type VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_distance VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_sort VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_lat DECIMAL(10,8),
                IN p_lng DECIMAL(11,8)
            )
            BEGIN
                SELECT
                    p.id,
                    Nombre AS title,
                    Descripcion AS description,
                    p.hours,
                    p.type,
                    p.mode,
                    p.status,
                    p.author,
                    p.id_usuario AS user_id,
                    p.image_urls,
                    p.location_id,
                    p.location_lat,
                    p.location_lng,
                    p.location_address,
                    p.created_at,
                    p.updated_at,
                    calcular_distancia(p_lat, p_lng, p.location_lat, p.location_lng) AS distancia_km
                FROM publicacions p
                WHERE p.location_lat IS NOT NULL
                AND p.location_lng IS NOT NULL
                AND (
                    p_q = ''
                    OR p.Nombre LIKE CONCAT('%', p_q, '%')
                    OR p.Descripcion LIKE CONCAT('%', p_q,'%')
                )
                AND (
                    p_type = 'all'
                    OR p.type = p_type
                )
                HAVING
                    p_distance = 'Cualquiera'
                    OR distancia_km <= CAST(p_distance AS DECIMAL(10,2))
                ORDER BY
                    CASE WHEN p_sort = 'newest' THEN p.created_at END DESC,
                    CASE WHEN p_sort = 'oldest' THEN p.created_at END ASC;
            END
        ");

        // 3. Obtener publicaciones cercanas filtradas y paginadas.
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicaciones_cercanas_filtradas_paginadas");

        DB::unprepared("
            CREATE PROCEDURE obtener_publicaciones_cercanas_filtradas_paginadas(
                IN p_q VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_type VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_distance VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_sort VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_lat DECIMAL(10,8),
                IN p_lng DECIMAL(11,8),
                IN p_limit INT,
                IN p_offset INT
            )
            BEGIN
                SELECT
                    p.id,
                    Nombre AS title,
                    Descripcion AS description,
                    p.hours,
                    p.type,
                    p.mode,
                    p.status,
                    p.author,
                    p.id_usuario AS user_id,
                    p.image_urls,
                    p.location_id,
                    p.location_lat,
                    p.location_lng,
                    p.location_address,
                    p.created_at,
                    p.updated_at,
                    calcular_distancia(p_lat, p_lng, p.location_lat, p.location_lng) AS distancia_km
                FROM publicacions p
                WHERE p.location_lat IS NOT NULL
                AND p.location_lng IS NOT NULL
                AND (
                    p_q = ''
                    OR p.Nombre LIKE CONCAT('%', p_q, '%')
                    OR p.Descripcion LIKE CONCAT('%', p_q,'%')
                )
                AND (
                    p_type = 'all'
                    OR p.type = p_type
                )
                AND (
                    p.status = 'active'
                )
                HAVING
                    p_distance = 'Cualquiera'
                    OR distancia_km <= CAST(p_distance AS DECIMAL(10,2))
                ORDER BY
                    CASE WHEN p_sort = 'newest' THEN p.created_at END DESC,
                    CASE WHEN p_sort = 'oldest' THEN p.created_at END ASC,
                    p.id DESC
                LIMIT p_limit OFFSET p_offset;
            END
        ");

        // 4. Obtener publicaciones filtradas, paginadas y con imagen.
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicaciones_cercanas_filtradas_paginadas_img");

        DB::unprepared("
            CREATE PROCEDURE obtener_publicaciones_cercanas_filtradas_paginadas_img(
                IN p_q VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_type VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_distance VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_sort VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_lat DECIMAL(10,8),
                IN p_lng DECIMAL(11,8),
                IN p_limit INT,
                IN p_offset INT
            )
            BEGIN
                SELECT
                    p.id,
                    Nombre AS title,
                    Descripcion AS description,
                    p.hours,
                    p.type,
                    p.mode,
                    p.status,
                    p.author,
                    p.id_usuario AS user_id,
                    imagen_primera.Direccion AS imagenDireccion,
                    p.location_id,
                    p.location_lat,
                    p.location_lng,
                    p.location_address,
                    p.created_at,
                    p.updated_at,
                    calcular_distancia(p_lat, p_lng, p.location_lat, p.location_lng) AS distancia_km
                FROM publicacions p
                LEFT JOIN (
                    SELECT
                        ip.id_publicacion,
                        MIN(i.id) AS imagen_id
                    FROM inter__imagen__public ip
                    INNER JOIN imagens i
                        ON ip.id_imagen = i.id
                    WHERE i.Tipo = 1
                    GROUP BY ip.id_publicacion
                ) imagen_seleccionada
                    ON p.id = imagen_seleccionada.id_publicacion
                LEFT JOIN imagens imagen_primera
                    ON imagen_seleccionada.imagen_id = imagen_primera.id
                WHERE p.location_lat IS NOT NULL
                AND p.location_lng IS NOT NULL
                AND (
                    p_q = ''
                    OR p.Nombre LIKE CONCAT('%', p_q, '%')
                    OR p.Descripcion LIKE CONCAT('%', p_q,'%')
                    OR p.author LIKE CONCAT ('%', p_q,'%')
                )
                AND (
                    p_type = 'all'
                    OR p.type = p_type
                )
                AND (
                    p.status = 'active'
                )
                AND (
                    p.visible = 1
                )
                HAVING
                    p_distance = 'Cualquiera'
                    OR distancia_km <= CAST(p_distance AS DECIMAL(10,2))
                ORDER BY
                    CASE WHEN p_sort = 'newest' THEN p.created_at END DESC,
                    CASE WHEN p_sort = 'oldest' THEN p.created_at END ASC,
                    p.id DESC
                LIMIT p_limit OFFSET p_offset;
            END
        ");

        // 5. Contar publicaciones cercanas filtradas.
        DB::unprepared("DROP PROCEDURE IF EXISTS contar_publicaciones_cercanas_filtradas");

        DB::unprepared("
            CREATE PROCEDURE contar_publicaciones_cercanas_filtradas(
                IN p_q VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_type VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_distance VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_sort VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_lat DECIMAL(10,8),
                IN p_lng DECIMAL(11,8)
            )
            BEGIN
                SELECT COUNT(*) AS total
                FROM (
                    SELECT
                        p.id,
                        calcular_distancia(p_lat, p_lng, p.location_lat, p.location_lng) AS distancia_km
                    FROM publicacions p
                    WHERE p.location_lat IS NOT NULL
                    AND p.location_lng IS NOT NULL
                    AND (
                        p_q = ''
                        OR p.Nombre LIKE CONCAT('%', p_q, '%')
                        OR p.Descripcion LIKE CONCAT('%', p_q,'%')
                    )
                    AND (
                        p_type = 'all'
                        OR p.type = p_type
                    )
                    AND (
                        p.status = 'active'
                    )
                    HAVING
                        p_distance = 'Cualquiera'
                        OR distancia_km <= CAST(p_distance AS DECIMAL(10,2))
                ) AS publicaciones_filtradas;
            END
        ");

        // 6. Obtener publicaciones del perfil de un usuario.
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicaciones_perfil_por_usuario_id");

        DB::unprepared("
            CREATE PROCEDURE obtener_publicaciones_perfil_por_usuario_id(
                IN p_usuario_id BIGINT
            )
            BEGIN
                SELECT
                    p.id,
                    p.Nombre,
                    p.Descripcion,
                    p.Tipo_Publicacion,
                    p.Tipo_Beneficio,
                    p.created_at,
                    p.visible,
                    o.Precio,
                    d.Presupuesto,
                    img.Direccion AS imagenDireccion
                FROM publicacions p
                LEFT JOIN ofertas o
                    ON p.id = o.id_publicacion
                LEFT JOIN demandas d
                    ON p.id = d.id_publicacion
                LEFT JOIN (
                    SELECT
                        ip.id_publicacion,
                        MAX(i.Direccion) AS Direccion
                    FROM inter__imagen__public ip
                    INNER JOIN imagens i
                        ON ip.id_imagen = i.id
                    WHERE i.Tipo = 1
                    GROUP BY ip.id_publicacion
                ) img
                    ON p.id = img.id_publicacion
                WHERE p.id_usuario = p_usuario_id
                AND p.status != 'deleted';
            END
        ");

        // 7. Obtener una publicación para editar.
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicacion_para_editar");

        DB::unprepared("
            CREATE PROCEDURE obtener_publicacion_para_editar(
                IN p_publicacion_id BIGINT,
                IN p_usuario_id BIGINT,
                IN p_es_admin BOOLEAN
            )
            BEGIN
                SELECT
                    p.id,
                    p.Nombre,
                    p.Descripcion,
                    p.Tipo_Publicacion,
                    p.Tipo_Beneficio,
                    p.status,
                    o.Precio,
                    d.Presupuesto,
                    img.Direccion AS imagenDireccion,
                    img.id AS imagenId
                FROM publicacions p
                LEFT JOIN ofertas AS o
                    ON p.id = o.id_publicacion
                LEFT JOIN demandas AS d
                    ON p.id = d.id_publicacion
                LEFT JOIN (
                    SELECT
                        ip.id_publicacion,
                        MAX(i.Direccion) AS Direccion,
                        MAX(i.id) AS id
                    FROM inter__imagen__public AS ip
                    INNER JOIN imagens i
                        ON ip.id_imagen = i.id
                    WHERE i.Tipo = 1
                    GROUP BY ip.id_publicacion
                ) img
                    ON p.id = img.id_publicacion
                WHERE p.id = p_publicacion_id
                AND (
                    p_es_admin = TRUE
                    OR p.id_usuario = p_usuario_id
                )
                LIMIT 1;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicacion_para_editar");
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicaciones_perfil_por_usuario_id");
        DB::unprepared("DROP PROCEDURE IF EXISTS contar_publicaciones_cercanas_filtradas");
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicaciones_cercanas_filtradas_paginadas_img");
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicaciones_cercanas_filtradas_paginadas");
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicaciones_cercanas_filtradas");
        DB::unprepared("DROP PROCEDURE IF EXISTS obtener_publicaciones_cercanas");
    }
};

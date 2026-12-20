
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Mensajes de todas las conversaciones de un usuario.
        DB::unprepared("
            CREATE PROCEDURE obtener_mensajes_de_conversaciones_por_usuario_id(
                IN p_usuario_id BIGINT
            )
            BEGIN
                SELECT
                    c.id AS conversation_id,
                    m.id,
                    m.id_usuario_origen,
                    m.id_usuario_destino,
                    m.Mensaje,
                    m.Tipo_Mensaje,
                    m.created_at
                FROM conversations c
                INNER JOIN mensajes m
                    ON (
                        m.id_usuario_origen = c.user_one_id
                        AND m.id_usuario_destino = c.user_two_id
                    )
                    OR (
                        m.id_usuario_origen = c.user_two_id
                        AND m.id_usuario_destino = c.user_one_id
                    )
                WHERE
                    c.user_one_id = p_usuario_id
                    OR c.user_two_id = p_usuario_id
                ORDER BY
                    c.id,
                    m.created_at ASC,
                    m.id ASC;
            END
        ");

        // Resumen de conversaciones del usuario.
        DB::unprepared("
            CREATE PROCEDURE obtener_resumen_conversaciones_por_usuario_id(
                IN p_usuario_id BIGINT
            )
            BEGIN
                SELECT
                    c.id AS id,
                    CASE
                        WHEN c.user_one_id = p_usuario_id
                            THEN c.user_two_id
                        ELSE c.user_one_id
                    END AS usuarioId,

                    CONCAT_WS(
                        ' ',
                        u.name,
                        u.Apellido_Paterno
                    ) AS nombre,

                    COALESCE(
                        CONCAT('/imagen/', img.Direccion),
                        CONCAT(
                            'https://picsum.photos/200?random=',
                            u.id
                        )
                    ) AS foto,

                    COALESCE(lm.Mensaje, '') AS ultimoMensaje,
                    COALESCE(lm.Tipo_Mensaje, 3) AS tipoUltimoMensaje,

                    COALESCE(
                        lm.id_usuario_origen = p_usuario_id,
                        0
                    ) AS esMensajeDelUsuarioPrincipal,

                    COALESCE(
                        DATE_FORMAT(lm.created_at, '%d/%m/%Y'),
                        ''
                    ) AS fechaUltimoMensaje,

                    (
                        SELECT COUNT(*)
                        FROM mensajes mn
                        WHERE mn.id_usuario_destino = p_usuario_id
                            AND mn.id_usuario_origen =
                                CASE
                                    WHEN c.user_one_id = p_usuario_id
                                        THEN c.user_two_id
                                    ELSE c.user_one_id
                                END
                            AND mn.read_at IS NULL
                    ) AS mensajesNoLeidos

                FROM conversations c

                INNER JOIN users u
                    ON u.id = CASE
                        WHEN c.user_one_id = p_usuario_id
                            THEN c.user_two_id
                        ELSE c.user_one_id
                    END

                LEFT JOIN LATERAL (
                    SELECT
                        m.Mensaje,
                        m.Tipo_Mensaje,
                        m.id_usuario_origen,
                        m.created_at
                    FROM mensajes m
                    WHERE
                        (
                            m.id_usuario_origen = c.user_one_id
                            AND m.id_usuario_destino = c.user_two_id
                        )
                        OR
                        (
                            m.id_usuario_origen = c.user_two_id
                            AND m.id_usuario_destino = c.user_one_id
                        )
                    ORDER BY m.created_at DESC, m.id DESC
                    LIMIT 1
                ) lm ON TRUE

                LEFT JOIN LATERAL (
                    SELECT i.Direccion
                    FROM imagens i
                    WHERE i.id_usuario_origen = u.id
                        AND i.Tipo = 0
                    ORDER BY i.created_at DESC, i.id DESC
                    LIMIT 1
                ) img ON TRUE

                WHERE c.user_one_id = p_usuario_id
                    OR c.user_two_id = p_usuario_id

                ORDER BY c.id DESC;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared(
            "DROP PROCEDURE IF EXISTS obtener_resumen_conversaciones_por_usuario_id;"
        );

        DB::unprepared(
            "DROP PROCEDURE IF EXISTS obtener_mensajes_de_conversaciones_por_usuario_id;"
        );
    }
};


<?php

declare(strict_types=1);

/**
 * Leitura única dos slugs de permissão.
 *
 * Quem grava grupos, itens e vínculos é o php/app.
 * php/app, php/app_nf, gsfacilFront e o guard da API só consultam por aqui,
 * sempre a partir de gs_Administrador.group_id.
 *
 * A empresa piloto (empresaID 1) vê todos os vínculos do grupo.
 * As demais vêem os vínculos da piloto (empresaID 1) e os do próprio cadastro.
 */
final class PermissionResolver
{
    /**
     * @param int|string $groupId
     * @param int|string $empresaId
     * @return list<string>
     */
    public static function slugs(PDO $pdo, $groupId, $empresaId)
    {
        $groupId = (int) $groupId;
        $empresaId = (int) $empresaId;
        if ($groupId <= 0 || $empresaId <= 0) {
            return array();
        }

        $sql = $pdo->prepare(
            'SELECT DISTINCT i.slug
             FROM permission_links l
             INNER JOIN permission_itens i ON i.id = l.id_permission_item
             WHERE l.id_permission_group = :group_id
               AND (
                    :empresa_id = 1
                    OR l.empresaID = 1
                    OR l.empresaID = :empresa_id_link
               )'
        );
        $sql->bindValue(':group_id', $groupId, PDO::PARAM_INT);
        $sql->bindValue(':empresa_id', $empresaId, PDO::PARAM_INT);
        $sql->bindValue(':empresa_id_link', $empresaId, PDO::PARAM_INT);
        $sql->execute();

        $slugs = array();
        foreach ($sql->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $slug = trim((string) (isset($row['slug']) ? $row['slug'] : ''));
            if ($slug !== '') {
                $slugs[] = $slug;
            }
        }

        return $slugs;
    }
}

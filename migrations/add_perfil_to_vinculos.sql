-- Migração: Adicionar id_perfil à tabela tb_usuario_vinculos
-- Executar uma única vez no banco de dados.

-- Passo 1: Adicionar coluna e índice
ALTER TABLE `tb_usuario_vinculos`
  ADD COLUMN `id_perfil` INT NULL DEFAULT NULL AFTER `id_usuario`,
  ADD INDEX `idx_uv_usuario_perfil` (`id_usuario`, `id_perfil`),
  ADD CONSTRAINT `fk_uv_id_perfil` FOREIGN KEY (`id_perfil`) REFERENCES `tb_perfis` (`id`) ON DELETE SET NULL;

-- Passo 2: Inferir id_perfil pelos vínculos existentes

-- Gestor OM → tb_cad_om
UPDATE `tb_usuario_vinculos` uv
INNER JOIN `tb_usuario_perfis` up ON up.id_usuario = uv.id_usuario
INNER JOIN `tb_perfis` p ON p.id = up.id_perfil AND p.nome = 'Gestor OM'
INNER JOIN `tb_cad_om` om ON om.nome = uv.vinculo
SET uv.id_perfil = p.id
WHERE uv.id_perfil IS NULL;

-- Gestor GU → tb_cad_gu
UPDATE `tb_usuario_vinculos` uv
INNER JOIN `tb_usuario_perfis` up ON up.id_usuario = uv.id_usuario
INNER JOIN `tb_perfis` p ON p.id = up.id_perfil AND p.nome = 'Gestor GU'
INNER JOIN `tb_cad_gu` gu ON gu.nome = uv.vinculo
SET uv.id_perfil = p.id
WHERE uv.id_perfil IS NULL;

-- Gestor Seção → tb_cad_classe
UPDATE `tb_usuario_vinculos` uv
INNER JOIN `tb_usuario_perfis` up ON up.id_usuario = uv.id_usuario
INNER JOIN `tb_perfis` p ON p.id = up.id_perfil AND p.nome = 'Gestor Seção'
INNER JOIN `tb_cad_classe` c ON c.nome = uv.vinculo
SET uv.id_perfil = p.id
WHERE uv.id_perfil IS NULL;

-- Gestor Escalão → tb_cad_gestao
UPDATE `tb_usuario_vinculos` uv
INNER JOIN `tb_usuario_perfis` up ON up.id_usuario = uv.id_usuario
INNER JOIN `tb_perfis` p ON p.id = up.id_perfil AND p.nome = 'Gestor Escalão'
INNER JOIN `tb_cad_gestao` g ON g.nome = uv.vinculo
SET uv.id_perfil = p.id
WHERE uv.id_perfil IS NULL;

-- Vínculos com id_perfil NULL restam como "globais" (compatibilidade retroativa)

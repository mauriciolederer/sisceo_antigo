-- Migração complementar: inferir id_perfil para usuários legados
-- (perfil em tb_usuarios.id_perfil, sem entrada em tb_usuario_perfis)

-- Gestor OM → tb_cad_om
UPDATE `tb_usuario_vinculos` uv
INNER JOIN `tb_usuarios` u ON u.id = uv.id_usuario
INNER JOIN `tb_perfis` p ON p.id = u.id_perfil AND p.nome = 'Gestor OM'
INNER JOIN `tb_cad_om` om ON om.nome = uv.vinculo
SET uv.id_perfil = p.id
WHERE uv.id_perfil IS NULL;

-- Gestor GU → tb_cad_gu
UPDATE `tb_usuario_vinculos` uv
INNER JOIN `tb_usuarios` u ON u.id = uv.id_usuario
INNER JOIN `tb_perfis` p ON p.id = u.id_perfil AND p.nome = 'Gestor GU'
INNER JOIN `tb_cad_gu` gu ON gu.nome = uv.vinculo
SET uv.id_perfil = p.id
WHERE uv.id_perfil IS NULL;

-- Gestor Seção → tb_cad_classe
UPDATE `tb_usuario_vinculos` uv
INNER JOIN `tb_usuarios` u ON u.id = uv.id_usuario
INNER JOIN `tb_perfis` p ON p.id = u.id_perfil AND p.nome = 'Gestor Seção'
INNER JOIN `tb_cad_classe` c ON c.nome = uv.vinculo
SET uv.id_perfil = p.id
WHERE uv.id_perfil IS NULL;

-- Gestor Escalão → tb_cad_gestao
UPDATE `tb_usuario_vinculos` uv
INNER JOIN `tb_usuarios` u ON u.id = uv.id_usuario
INNER JOIN `tb_perfis` p ON p.id = u.id_perfil AND p.nome = 'Gestor Escalão'
INNER JOIN `tb_cad_gestao` g ON g.nome = uv.vinculo
SET uv.id_perfil = p.id
WHERE uv.id_perfil IS NULL;

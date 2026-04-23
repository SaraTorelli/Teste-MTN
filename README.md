# CRUD Usuarios - React + WordPress REST API

## Como executar

```bash
docker compose up --build

Aguarde cerca de 1 minuto para o WordPress instalar e configurar tudo.

Enderecos de acesso
| Servico | URL |
|---------|-----|
| Frontend (React) | http://localhost:3000 |
| WordPress Admin | http://localhost:8080/wp-admin |
| API direta (GET) | http://localhost:8080/wp-json/crud/v1/usuarios |
| API via proxy (GET) | http://localhost:3000/api/usuarios |

API Endpoints
Todos acessiveis em http://localhost:8080/wp-json/crud/v1/ ou via proxy em http://localhost:3000/api/
| Metodo | Rota | Descricao |
|--------|------|-----------|
| GET | /usuarios | Listar todos |
| POST | /usuarios | Criar novo |
| PUT | /usuarios/{id} | Atualizar |
| DELETE | /usuarios/{id} | Deletar |

Exemplo de uso da API
Criar usuario:
curl -X POST http://localhost:8080/wp-json/crud/v1/usuarios \
  -H "Content-Type: application/json" \
  -d '{"nome":"Joao Silva","email":"joao@teste.com","senha":"123456","cpf":"123.456.789-00","dataNascimento":"1990-01-15"}'

  Estrutura do projeto
frontend/ - React (Vite) com CSS e JS separados
backend/ - WordPress com plugin de CRUD via REST API


---

**Resumo das mudanças do original para esta versao:**

| Aspecto | Original | Nova versao |
|---------|----------|-------------|
| Dados | localStorage | WordPress REST API |
| React | CDN via `<script>` | Vite + npm (modulos) |
| CSS | Tudo no `<style>` | 6 arquivos `.css` separados |
| JS | Tudo no `<script type="text/babel">` | 12 arquivos `.jsx` + 2 `.js` separados |
| Deploy | Nginx servindo 1 HTML | Docker multi-stage (build + nginx) |
| API | Nenhuma | WordPress com CORS habilitado |
| Proxy | Nenhum | Nginx proxy `/api/` para WordPress |
| ACF | Obrigatorio | Opcional (usa `post_meta` direto) |
# prontuario-filament

Projeto para gerenciamento de pacientes e agenda.

## Instalação

1. Clone o projeto.
```bash
git clone https://github.com/luiza-calderon/prontuario-filament
```

2. Acesse o repositório e instale as dependências.
```bash
cd ./prontuario-filament
```
```bash
composer install
```

3. Copie o arquivo .env.example e configure seu banco de dados.
```bash
cp .env.example .env
```
```bash
# .env

# ...
DB_HOST=seu_host
DB_PORT=3306
DB_DATABASE=seu_nome_banco
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha
# ...
```

4. Construa as tabelas do banco.
 - Utilize a flag `--seed` após o comando abaixo para popular as tabelas.
```bash
php artisan migrate
```

4. Gere a chave da sua aplicação Laravel.
```bash
php artisan key:generate
```

5. Inicialize a aplicação localmente.
```bash
composer run dev
```

6. Após a inicialização, acesse http://localhost:8000/admin.

## Print Screens

1. Dashboard
![Dashboard](./docs/images/1_dashboard.png)

2. Busca global
![Busca global](./docs/images/2_global_search.png)

3. Atendimentos
![Atendimentos](./docs/images/3_appointments.png)

4. Atendimentos - Filtros
![Atendimentos - Filtros](./docs/images/4_appointments_filters.png)

5. Atendimentos - Fomulário de cadastro
![Atendimentos - Fomulário de cadastro](./docs/images/5_appointments_create.png)

6. Atendimentos - Fomulário de edição
![Atendimentos - Fomulário de edição](./docs/images/6_appointments_edit.png)

7. Pacientes
![Pacientes](./docs/images/7_patients.png)

8. Pacientes - Fomulário de cadastro
![Pacientes - Fomulário de cadastro](./docs/images/8_patients_create.png)

## Próximos passos

- TESTES!!!
- Criar ações rápidas para reagendamento.
- Criar uma página pública para o paciente consultar seus atendimentos e o que foi anotado pelo usuário.
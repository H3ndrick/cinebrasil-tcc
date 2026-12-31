# CI/CD e system design no Cine Brasil

Material de estudo: cada etapa aplica uma tecnologia a um problema que o site já tem e ganha uma página aqui, com o problema, como funciona, como ver funcionando e um exercício.

O tamanho atual do Cine Brasil **não exige** Kafka nem Kubernetes. Eles estão aqui para aprender, e o site precisa continuar funcionando sem eles.

| Etapa | Problema no Cine Brasil | Situação |
|---|---|---|
| 1. [CI com GitHub Actions](01-ci.md) | Não havia testes automáticos: um erro só aparecia com o site no ar | em revisão |
| 2. Docker ([#34](https://github.com/H3ndrick/cinebrasil-tcc/issues/34)) | Cada máquina roda versões diferentes de PHP e de banco | a fazer |
| 3. Cache com Redis ([#35](https://github.com/H3ndrick/cinebrasil-tcc/issues/35)) | O cache e o limite de tentativas ficam em arquivos, que duas cópias do site não compartilham | a fazer |
| 4. Busca com Elasticsearch ([#36](https://github.com/H3ndrick/cinebrasil-tcc/issues/36)) | `LIKE '%termo%'` lê a tabela inteira e não tolera erro de digitação | a fazer |
| 5. Eventos com Kafka ([#37](https://github.com/H3ndrick/cinebrasil-tcc/issues/37)) | Push e e-mail são enviados dentro da própria requisição | a fazer |
| 6. Kubernetes com kind ([#38](https://github.com/H3ndrick/cinebrasil-tcc/issues/38)) | Se o único servidor cai, o site cai | a fazer |
| 7. CD ([#39](https://github.com/H3ndrick/cinebrasil-tcc/issues/39)) | A publicação é manual, por um FTP instável | a fazer |

## Onde cada coisa roda

- **Site público (InfinityFree):** hospedagem compartilhada, com PHP, MariaDB e FTP. Não roda containers, Redis, Elasticsearch nem Kafka.
- **Arquitetura completa (sua máquina):** Docker e, depois, Kubernetes local, com o mesmo código. Cada serviço extra é ligado por configuração; sem ela, o site usa o que já usa hoje.

## Branches

`develop` recebe os PRs. `main` é a produção: só o que está nela vai ao ar.

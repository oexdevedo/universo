# Tema Modern — HumHub 1.19

Tema filho do tema oficial **HumHub**, criado para modernizar a interface sem
alterar os arquivos do core. O tema usa SCSS, fontes self-hosted e Font Awesome 7.

## O que muda

- **Tipografia**: Inter (texto) e Plus Jakarta Sans (títulos), servidas localmente
  em `resources/fonts` — nenhuma dependência de Google Fonts/CDN.
- **Ícones**: Font Awesome Free 7.3.1 em `resources/fontawesome`, com
  `v4-shims` para manter compatibilidade com as classes `fa-*` usadas pelo core.
- **Cores**: canvas azul-claro com brilhos azul/ciano, cartões brancos
  flutuantes e acentos em azul (`#3b6dff`), ciano (`#38bdf8` / `#43c6f5`) e
  pêssego (`#ffb648`).
- **Forma**: cantos bem arredondados (24–28 px), sombras difusas, header em
  vidro, botões e campos em pílula, tags pastel.
- **Login**: canvas azul, card centralizado em vidro branco e título escuro,
  preservando o background personalizado (`login-layout-background`).
- **Layout**: header flutuante em duas barras de vidro (62 px + 56 px) e
  `theme-color` para a barra do navegador mobile.

## Estrutura

```
themes/Modern/
├── README.md
├── scss/
│   ├── variables.scss   # tokens do tema (cores, fontes, raios, sombras)
│   ├── _root.scss       # custom properties --modern-* e --hh-*
│   ├── _theme.scss      # overrides dos componentes do HumHub
│   ├── build.scss       # importado pelo HumHub depois do core
│   └── entry.scss       # entry completo para builds manuais (sem PHP)
├── resources/
│   ├── css/theme.css    # CSS pré-compilado (fallback sem PHP)
│   ├── fonts/           # Inter + Plus Jakarta Sans (woff2)
│   └── fontawesome/     # FA 7.3.1 (css + webfonts)
└── views/layouts/
    └── head.php         # preload de fontes, FA7 e meta theme-color
```

## Ativação

O tema já está configurado como padrão em `protected/config/common.php`:

```php
'components' => [
    'view' => [
        'theme' => [
            'class' => \humhub\components\Theme::class,
            'name' => 'Modern',
            'basePath' => '@themes/Modern',
        ],
    ],
],
```

Também é possível ativá-lo pela interface em **Administração → Aparência → Tema**
ou via console:

```bash
php yii theme/switch Modern
```

## Recompilar o CSS

O HumHub usa o `resources/css/theme.css` pré-compilado. Ele só compila o SCSS
quando esse arquivo **não existe** (instalação nova ou CSS apagado) ou quando as
configurações de design são salvas no painel. Depois de alterar os arquivos
`scss/`, recompile manualmente para atualizar o CSS publicado:

```bash
sass \
  --no-source-map \
  --style=compressed \
  themes/Modern/scss/entry.scss \
  themes/Modern/resources/css/theme.css
```

O `scss/entry.scss` já replica a ordem de imports do
`ThemeHelper::buildCss()` (variáveis do tema, variáveis do core, Bootstrap,
componentes do core e, por fim, os overrides do Modern). As variáveis do tema
usam `!default`, então as cores definidas no painel continuam valendo mesmo
quando o SCSS é recompilado.

Depois de recompilar, limpe o cache de assets publicado (por exemplo, apagando
`static/assets/*` ou `assets/*`, conforme a instalação) para o navegador receber
o novo arquivo.

## Personalização

- Cores, fontes, raios e sombras: `scss/variables.scss` (afeta o build do
  Bootstrap/HumHub) e `scss/_root.scss` (custom properties em runtime). Todas as
  variáveis usam `!default`, então as cores escolhidas em
  **Administração → Aparência** continuam tendo prioridade.
- O canvas azul, o header em vidro e os tokens `--modern-*` ficam em
  `_root.scss`. Para acompanhar uma cor primária personalizada, ajuste
  `--modern-gradient`, `--modern-canvas`, `--modern-glass` e
  `--modern-primary-strong` nesse arquivo e recompile.
- Ajustes finos de componentes: `scss/_theme.scss`.
- Para trocar as fontes, substitua os `.woff2` em `resources/fonts` e atualize os
  `@font-face` no início de `_theme.scss` e os `preload` em `views/layouts/head.php`.

## Compatibilidade

- HumHub 1.19.x / Bootstrap 5.3.
- O CSS pré-compilado evita a necessidade de PHP para gerar o tema, mas manter o
  SCSS válido garante que o HumHub possa recompilá-lo após atualizações.
- As URLs de fontes e ícones são relativas (`../fonts`, `../fontawesome`) porque o
  CSS publicado fica em `assets/.../resources/css/theme.css`.

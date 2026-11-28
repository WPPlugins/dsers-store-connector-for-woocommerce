# Rebuild the DSers plugin front end

Use Node.js 22 from the root of a locally extracted plugin ZIP. The Vue source is
in `src/`, and the Webpack build tools and configuration are in `build/` and
`config/`. Restore the assets and configuration files to the paths Webpack expects,
then install the locked dependencies and build the JavaScript and CSS.

```sh
cp static/img/permalinks.png src/assets/permalinks.png
cp static/img/wp-logo.png src/assets/wp-logo.png
cp build/babelrc.json .babelrc
cp build/postcssrc.js .postcssrc.js
cp build/eslintrc.js .eslintrc.js
npm ci --ignore-scripts
NODE_OPTIONS=--openssl-legacy-provider npm run build
```

Find the rebuilt JavaScript and CSS in `dist/static/`.

// webpack.config.js
// EMPLACEMENT : vitrine-maillots/webpack.config.js (RACINE du projet)
// Ce fichier doit être au même niveau que composer.json et package.json

const Encore = require('@symfony/webpack-encore');

if (!Encore.isRuntimeEnvironmentConfigured()) {
    Encore.configureRuntimeEnvironment(process.env.NODE_ENV || 'dev');
}

Encore
    .setOutputPath('public/build/')
    .setPublicPath('/build')

    // Fichier d'entrée principal
    .addEntry('app', './assets/js/app.js')

    .splitEntryChunks()
    .enableSingleRuntimeChunk()
    .cleanupOutputBeforeBuild()
    .enableBuildNotifications()
    .enableSourceMaps(!Encore.isProduction())
    .enableVersioning(Encore.isProduction())

    // Activer Sass/SCSS
    .enableSassLoader()

    // Copier les fonts Font Awesome
    .copyFiles({
        from: './node_modules/@fortawesome/fontawesome-free/webfonts',
        to: 'webfonts/[name].[ext]'
    })
;

module.exports = Encore.getWebpackConfig();

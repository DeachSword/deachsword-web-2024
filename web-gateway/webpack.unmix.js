
const Autoprefixer = require('autoprefixer');
const { CleanWebpackPlugin } = require('clean-webpack-plugin');
const TerserPlugin = require('terser-webpack-plugin');
const TsconfigPathsPlugin = require('tsconfig-paths-webpack-plugin');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const { WebpackManifestPlugin } = require('webpack-manifest-plugin');
const CopyPlugin = require('copy-webpack-plugin');
const CssMinimizerPlugin = require('css-minimizer-webpack-plugin');
var WebpackObfuscator=require('webpack-obfuscator');



// built-in imports
const fs = require('fs');
const path = require('path');
const webpack = require('webpack');

const env = process.env.NODE_ENV || 'development';
console.log('env:' + env);
const inProduction = env === 'production' || process.argv.includes('-p');
/*
 |--------------------------------------------------------------------------
 | Mix Asset Management
 |--------------------------------------------------------------------------
 |
 | Mix provides a clean, fluent API for defining some Webpack build steps
 | for your Laravel application. By default, we are compiling the Sass
 | file for the application as well as bundling up all the JS files.
 |
 */
// #region helpers
// Most plugins should follow webpack's own interpolation format:
// https://github.com/webpack/loader-utils#interpolatename
function outputFilename(name, ext = '.[ext]', hashType = 'contenthash:8') {
    return `${name}.[${hashType}]${ext}`;
}

function resolvePath(...segments) {
    return path.resolve(__dirname, ...segments);
}

const output = {
    filename: outputFilename('js/[name]', '.js'),
    path: resolvePath('public/assets'),
    publicPath: '/assets/',
};

class Manifest {
    constructor(options = {}) {
        this.fileName = options.fileName;
    }

    apply(compiler) {
        compiler.hooks.afterEmit.tap({ name: 'Manifest' }, (compilation) => {
            const json = compilation.getStats().toJson({
                // Disable data generation of everything we don't use
                all: false,
                // Add asset Information
                assets: true,
                // Show cached assets (setting this to `false` only shows emitted files)
                cachedAssets: true,
            });

            const manifest = {};
            json.assets.forEach((asset) => {
                let name = asset.name;
                if (!(name.startsWith('js/') || name.startsWith('css/'))) return;
                if (name.endsWith('.map')) return;

                // remove hash from name.
                if (name.lastIndexOf('?') > 0) {
                    // querystring version
                    name = name.substring(0, name.lastIndexOf('?'));
                } else {
                    // hash in filename version
                    const extname = path.extname(name);
                    let basename = name.substring(0, name.lastIndexOf(extname));
                    basename = basename.substring(0, basename.lastIndexOf('.'));

                    name = `${basename}${extname}`;
                }

                manifest[name] = path.join(compiler.options.output.publicPath, asset.name);
            });

            // directory might not exist when using webpack-dev-server because it
            // doesn't write to the same location as the manifest file.
            const dirname = path.dirname(this.fileName);
            if (!fs.existsSync(dirname)) {
                fs.mkdirSync(dirname, { recursive: true });
            }

            fs.writeFileSync(this.fileName, JSON.stringify(manifest, null, 2));
        });
    }
}

// #region entrypoints and output
const entry = {};
const entrypointDirs = [
    'resources/assets/less/entrypoints',
    'resources/assets/lib/entrypoints',
];
const supportedExts = new Set(['.coffee', '.less', '.ts', '.tsx']);
for (const entrypointsPath of entrypointDirs) {
    fs.readdirSync(resolvePath(entrypointsPath), { withFileTypes: true }).forEach((item) => {
        if (item.isFile()) {
            const filename = item.name;
            const ext = path.extname(filename);

            if (supportedExts.has(ext)) {
                const entryName = path.basename(filename, ext);

                if (entry[entryName] == null) {
                    entry[entryName] = [];
                }
                entry[entryName].push(resolvePath(entrypointsPath, filename));
            }
        }
    });
}

// #region optimization and chunk splitting settings
function partialPathCheck(pathCheck, partialPathArray) {
    return pathCheck.includes(['', ...partialPathArray, ''].join(path.sep));
}

const docsOnlyLibraries = [

];

const cacheGroups = {
    commons: {
        chunks: 'initial',
        minChunks: 2,
        name: 'commons',
        priority: -20,
    },
    vendor: {
        chunks: 'initial',
        name: 'vendor',
        priority: -10,
        reuseExistingChunk: true,
        // Doing it this way doesn't split the css imported via app.less from the main css bundle.
        test: (module) => module.resource && (
            partialPathCheck(module.resource, ['node_modules'])
            && docsOnlyLibraries.every((p) => !partialPathCheck(module.resource, p))
        ),
    },
};

const optimization = {
    moduleIds: 'deterministic',
    runtimeChunk: {
        name: 'runtime',
    },
    splitChunks: {
        cacheGroups,
    },

};

if (inProduction) {
    optimization.minimizer = [
        new TerserPlugin({
            terserOptions: {
                safari10: true,
                sourceMap: true,
            },
        }),
        new CssMinimizerPlugin({
            // sourceMap: true,
        }),
    ];
}

const plugins = [
    new webpack.ProvidePlugin({
        $: 'jquery',
        _: 'lodash',
        d3: 'd3', // TODO: d3 is fat and probably should have it's own chunk
        jQuery: 'jquery',
        moment: 'moment',
        React: 'react',
        ReactDOM: 'react-dom',
        Turbolinks: 'turbolinks',
        Buffer: ['buffer', 'Buffer'],
        // crypto: ['crypto-js'],
    }),
    new webpack.ProvidePlugin({
        process: 'process/browser.js',
    }),
    new webpack.IgnorePlugin({
        // don't add moment locales to bundle.
        contextRegExp: /moment$/,
        resourceRegExp: /^\.\/locale$/,
    }),
    new MiniCssExtractPlugin({
        filename: outputFilename('css/[name]', '.css'),
    }),
    new CopyPlugin({
        patterns: [
            { from: 'node_modules/moment/locale', to: outputFilename('js/moment-locales/[name]') },
        ],
    }),
    new WebpackManifestPlugin({
        filter: (file) => file.path.match(/^\/assets\/(?:css|js)\/.*\.(?:css|js)$/) !== null,
        map: (file) => {
            const baseDir = file.path.match(/^\/assets\/(css|js)\//)?.[1];
            if (baseDir !== null && !file.name.startsWith(`${baseDir}`)) {
                file.name = `${baseDir}/${file.name}`;
            }

            return file;
        },
    }),
];
if (!inProduction) {
    // there is an issue (bug?) where assets loaded via file-loader don't show up in the stats
    // when recompiling css so they end up being considered stale.
    plugins.push(new CleanWebpackPlugin({ cleanStaleWebpackAssets: false }));
}

module.exports = {
    // devtool: 'source-map',
    entry,
    mode: inProduction ? 'production' : 'development',
    module: {
        rules: [
            {
                test: /\.mjs$/,
                include: /node_modules/,
                type: "javascript/auto",
            },
            {
                test: /\.coffee$/,
                use: ['coffee-loader']
            },
            {
                test: /\.css$/,
                use: [
                    MiniCssExtractPlugin.loader,
                    'css-loader'
                ]
            },
            {
                test: /\.tsx?$/,
                use: [{
                    loader: 'ts-loader',
                    options: {
                        transpileOnly: true,
                    }
                }],
                exclude: /node_modules/,
            },
            {
                test: /\.less$/,
                use: [
                    MiniCssExtractPlugin.loader,
                    {
                        loader: 'css-loader',
                        options: {
                            importLoaders: 1,
                            sourceMap: true,
                            url: false
                        },
                    },
                    {
                        loader: 'postcss-loader',
                        options: {
                            postcssOptions: {
                                plugins: [
                                    require("tailwindcss"),
                                    Autoprefixer
                                ],
                            }
                        },
                    },
                    { loader: 'less-loader', options: { sourceMap: true } },
                ],
            },
        ]
    },
    optimization,
    output,
    plugins,
    resolve: {
        extensions: ['*', '.js', '.ts', '.tsx', '.coffee', '.mjs'],
        modules: [
            resolvePath('resources/assets/lib'),
            resolvePath('resources/assets/coffee'),
            'node_modules',
        ],
        plugins: [
            new TsconfigPathsPlugin(),
            // new webpack.ProvidePlugin({
            // process: 'process/browser',
            // Buffer: ['buffer', 'Buffer'],
            // })
        ],
        fallback: {
            "crypto": require.resolve("crypto-browserify"),
            "stream": require.resolve("stream-browserify"),
            buffer: require.resolve('buffer/'),
        },
    },
    stats: {
        entrypoints: false,
        errorDetails: false,
        excludeAssets: [
            // exclude copied files
            /^js\/(moment-locales|locales)\//,
            /^fonts/,
            /^images/,
        ],
    }
};

// mix.js('resources/assets/coffee/d4dj/*', 'public/jc/d4dj');

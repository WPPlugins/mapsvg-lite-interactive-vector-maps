import { fileURLToPath } from 'url';
import { dirname } from 'path';

const __dirname = dirname(fileURLToPath(import.meta.url));

export default {
    entry: './js/mapsvg-admin/gutenberg/mapsvg-gutenberg.js',
    output: {
        path: __dirname,
        filename: 'dist/mapsvg-gutenberg.build.js',
    },
    module: {
        rules: [
            {
                test: /\.js$/,
                exclude: /node_modules/,
                use: [
                    {
                        loader: 'babel-loader',
                        options: {
                            presets: ['@babel/preset-react']
                        }
                    }
                ],
            }
        ]
    },
};
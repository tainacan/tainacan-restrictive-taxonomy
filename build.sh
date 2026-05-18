echo "Compiling necessary stuff..."
cd ./tainacan-restrictive-taxonomy
# npm install
# npm run build
cd ../

if [ -z "$1" ]
then
    echo "Done!"
else
    echo "Done. Moving files to destination folder: $1"
    rm -rf $1/tainacan-restrictive-taxonomy
    cp -r ./tainacan-restrictive-taxonomy $1
    echo "Cleaning some files not necessary for the plugin to work..."
    rm -f $1/tainacan-restrictive-taxonomy/package.json
    rm -f $1/tainacan-restrictive-taxonomy/package-lock.json
    rm -rf $1/tainacan-restrictive-taxonomy/node_modules
    rm -rf $1/tainacan-restrictive-taxonomy/src
    echo "Done!"
fi
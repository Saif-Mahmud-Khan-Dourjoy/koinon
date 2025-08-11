#!/bin/bash

set -e

export PATH="$HOME/bin/Overlay:$PATH"

install_nvm() {
    if [ ! -d "$HOME/.nvm" ]; then
        echo "Installing nvm..."
        curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.40.3/install.sh | bash
    fi
}

setup_nodejs() {
    install_nvm
    
    export NVM_DIR="$HOME/.nvm"
    [ -s "$NVM_DIR/nvm.sh" ] && \. "$NVM_DIR/nvm.sh"
    [ -s "$NVM_DIR/bash_completion" ] && \. "$NVM_DIR/bash_completion"
    
    echo "Installing Node.js LTS..."
    nvm install --lts
    nvm use --lts
}

echo "Updating repository..."
BRANCH=$(git rev-parse --abbrev-ref HEAD)
git fetch origin
git reset --hard origin/$BRANCH

echo "Installing PHP dependencies..."
$HOME/bin/Overlay/php ../bin/composer.phar install --no-dev

echo "Setting up Node.js/npm..."
setup_nodejs

echo "Installing npm dependencies..."
npm ci --verbose || { echo "npm ci failed with exit code $?"; exit 1; }
echo "npm dependencies installed successfully"

echo "Running database migrations..."
./vendor/bin/phinx migrate

echo "Deployment completed successfully!"

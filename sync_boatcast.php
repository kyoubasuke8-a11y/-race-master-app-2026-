name: Sync BOATCAST

on:
  workflow_dispatch:
  schedule:
    - cron: '0 * * * *'

permissions:
  contents: write

jobs:
  sync:
    runs-on: ubuntu-latest
    steps:
      - name: Checkout
        uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'

      - name: Install BOATCAST scraper
        run: composer require boatrace/scraper-boatcast:^0.3.0 --no-interaction

      - name: Fetch exhibition data
        run: php sync_boatcast.php

      - name: Save data
        run: |
          git config user.name "github-actions[bot]"
          git config user.email "41898282+github-actions[bot]@users.noreply.github.com"
          git add data/boatcast/
          git diff --cached --quiet || git commit -m "Update BOATCAST data"
          git push

#!/bin/python3
"""
This script checks all .php translation files for missing and duplicated keys.

known false positives:
- vars("... with double quotes
- vars('...' with something after the closing quote (e.g. vars('option-'.$i))
"""

import os
import re
import sys

translationTypes = ['menu', 'vars']
languages = [ 'de', 'en' ]

HEADER_SIZE = 2
FOOTER_SIZE = 1

def help():
    print(f"""
Usage: python compare.py [FLAGS] where FLAGS can be:
--warn                Output warnings for keys defined, but not used anywhere in source codes. This might have many false positives and is disabled by default.
--print-translations  Print translations in other languages of keys missing in one language.
""");

def pretty(key, size):
    return key + ' ' * (size - len(key))

def showErrors(segmentName):
    keysPerLanguage = {}
    translations = {}

    errors = False
    for language in languages:
        translations[language] = {}
        filename = f'{segmentName}.{language}.php'
        with open(filename, 'r') as file:
            lines = file.readlines()
            if lines[HEADER_SIZE-1][:8] != 'return [': # not taking the last characters, which contain the newline and are potentially OS-dependent
                print(f'Warning: in {filename}, expected line {HEADER_SIZE} to be `return [`, but it is `{lines[HEADER_SIZE-1][:-1]}` instead.')
            if lines[-FOOTER_SIZE][:2] != '];':
                print(f'Warning: in {filename}, expected line {FOOTER_SIZE-1} from end to be `];`, but it is `{lines[-FOOTER_SIZE][:-1]}` instead.')
            lines = lines[HEADER_SIZE:-FOOTER_SIZE]
            INDENT = lines[0].index("'") + 1 #also stripping '
            lines = [ line[INDENT:] for line in lines ]

            keys = []
            for line in lines:
                sep = line.index("'")
                key = line[:sep]
                value = line[sep+6:-3] # 6 characters before : `' => "` and 3 after: `",\n`
                keys.append(key)
                translations[language][key] = value
            keys.sort()
            keysPerLanguage[language] = keys

    reference = languages[0]
    for i in range(1, len(keysPerLanguage[reference])):
        if keysPerLanguage[reference][i] == keysPerLanguage[reference][i-1]:
            print(f'Duplicated key { keysPerLanguage[reference][i] }')
            errors = True

    regexp = re.compile(segmentName + r"\(\s*'([^']*)")

    usedVars = []
    filesUsingVars = {}
    for folder, subfolder, files in os.walk('../src'):
        for filename in files:
            filepath = os.path.join(folder, filename)
            with open(filepath, 'r') as file:
                matches = regexp.findall(file.read())
                usedVars += matches
                for match in matches:
                    if match not in filesUsingVars:
                        filesUsingVars[match] = []
                    filesUsingVars[match].append(filepath)

    usedVars = set(usedVars)

    reference = languages[0]
    refKeysAsSet = set(keysPerLanguage[reference])

    for key in usedVars.difference(refKeysAsSet):
        print(f'{pretty(key, 25)} undefined - but used by', filesUsingVars[key])
        errors = True
    if '--warn' in sys.argv:
        for key in refKeysAsSet.difference(usedVars):
            print(f'[Warning] key {pretty(key, 20)} defined but not used')

    for otherLang in languages[1:]:
        keysAsSet = set(keysPerLanguage[language])
        for key in keysAsSet.difference(refKeysAsSet):
            print(f'{language} sets extra key {key}')
            errors = True
        for key in refKeysAsSet.difference(keysAsSet):
            if '--print-translations' in sys.argv:
                print(f'{ language } is missing key {pretty(key, 20)} - `{ translations[reference][key] }`')
            else:
                print(f'{ language } is missing key {key}')
            errors = True

    return errors

if __name__ == '__main__':
    if '--help' in sys.argv:
        help()
        sys.exit(0)

    with os.scandir('.') as dirs:
        for entry in dirs:
            if entry.name == 'compare.py':
                continue
            parts = entry.name.split('.')
            if len(parts) == 3 and parts[0] in translationTypes and parts[1] in languages and parts[2] == 'php':
                continue
            print(f'Warning: extra file or folder {entry.name} in the translations/ folder')

    for segmentName in translationTypes:
        print(f'---For {segmentName}---')
        errors = showErrors(segmentName)
        if not errors:
            print('No errors detected!')

@echo off
setlocal enabledelayedexpansion

REM Crawl like your social skills – deep and directionless
for /r %%F in (*.html.html *.htm.html *.php.html *.pl.html) do (
    set "old=%%~nxF"
    set "new="
    REM Strip the dumb double extension
    if /i "!old!" neq "!old:.html.html=!" set "new=!old:.html.html=.html!"
    if /i "!old!" neq "!old:.htm.html=!" set "new=!old:.htm.html=.html!"
    if /i "!old!" neq "!old:.php.html=!" set "new=!old:.php.html=.html!"
    if /i "!old!" neq "!old:.pl.html=!" set "new=!old:.pl.html=.html!"

    if defined new (
        echo Renaming: "%%~fF" to "%%~dpF!new!"
        ren "%%~fF" "!new!"
    )
)

endlocal

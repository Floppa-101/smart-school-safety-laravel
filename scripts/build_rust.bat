@echo off
setlocal
cd /d "%~dp0..\rust_engine"
cargo test --release
if %errorlevel% neq 0 exit /b %errorlevel%
cargo build --release --target-dir "%~dp0..\rust_engine\target"
if %errorlevel% neq 0 exit /b %errorlevel%
if not exist "%~dp0..\bin" mkdir "%~dp0..\bin"
copy /Y "target\release\spatial_risk_engine.exe" "%~dp0..\bin\spatial_risk_engine.exe" >nul
echo Build complete: bin\spatial_risk_engine.exe

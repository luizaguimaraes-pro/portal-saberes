# Trabalhador isolado de mídia: a mesma imagem do site (PHP + Imagick) com as ferramentas de vídeo e de
# metadados. Lê arquivos enviados por terceiros, por isso roda sem internet, sem privilégios e só leitura
# (ver serviço "midia" no docker-compose.yml).
FROM wordpress:php8.3-apache
RUN apt-get update \
 && apt-get install -y --no-install-recommends ffmpeg libimage-exiftool-perl util-linux \
 && rm -rf /var/lib/apt/lists/*
# ImageMagick só lê os formatos do acervo (fecha os decodificadores mais atacados: MVG, MSL, PS, SVG, URL…)
COPY policy.xml /etc/ImageMagick-6/policy.xml

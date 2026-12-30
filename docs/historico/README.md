# Arquivos históricos da urna

[Guia do sorteio](../sorteio.md) · [Página inicial](../../README.md)

As cópias de leitura foram extraídas dos pacotes locais de distribuição, sem editar o conteúdo de `app/Services/Urna.php`. A extensão adicional `.txt` mantém as versões anteriores fora do código executado pelo sistema. Os pacotes de instalação ficam fora do repositório.

Os valores abaixo identificam os arquivos disponíveis no momento desta publicação. Eles permitem comparar cópias. Não certificam a data de implantação nem o conteúdo que estava na hospedagem durante a transmissão.

## Versão 1.0.15

[Urna-1.0.15.php.txt](Urna-1.0.15.php.txt)

~~~text
SHA-256  Urna-1.0.15.php.txt
16fced31ef54bbb31e0671580168ef951f1eed3a157a73a334e2b1b4ee00b22f
SHA-256  lagodepedra-v1.0.15.zip
eaba8d3ef4ab36eb4cd39069c933b9e3c26fca17bd8bc17106b087c8db529c63
~~~

## Versão 1.0.16

[Urna-1.0.16.php.txt](Urna-1.0.16.php.txt)

~~~text
SHA-256  Urna-1.0.16.php.txt
206d66bda0209316f707c43e5efc61d67978b3029f6970c6563562dbdfe1b009
SHA-256  lagodepedra-v1.0.16.zip
5dc7dec3f6243f4a1310123754a10591373ee05d41e2d67e727dc1171a73c902
~~~

## Versão 1.0.17

[Urna.php](../../app/Services/Urna.php)

~~~text
SHA-256  Urna.php
c226be7d5c441ef4ccd7d56eb6e1c6b18cb81c18c0a33372677af28b8b2251af
SHA-256  lagodepedra-v1.0.17.zip
e598f77ffdccb69eb1fc96e0c8552388eb25379a9d5103341ca58117870b70b3
~~~

## Comparação local no PowerShell

Execute na raiz do repositório. Compare o resultado de cada arquivo com o valor correspondente acima.

~~~powershell
Get-FileHash docs/historico/*.txt -Algorithm SHA256
Get-FileHash app/Services/Urna.php -Algorithm SHA256
~~~

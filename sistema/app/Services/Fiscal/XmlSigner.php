<?php

namespace App\Services\Fiscal;

use DOMDocument;
use DOMElement;
use RuntimeException;

/** Assinatura XMLDSig enveloped (C14N 1.0) do elemento referenciado por Id, como exigido pela NFS-e Nacional. */
class XmlSigner
{
    private const DS = 'http://www.w3.org/2000/09/xmldsig#';

    public static function assinar(string $xml, string $tag, Certificado $cert): string
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->preserveWhiteSpace = true;
        $doc->loadXML($xml);
        $alvo = $doc->getElementsByTagName($tag)->item(0);
        if (! $alvo instanceof DOMElement || ! $alvo->getAttribute('Id')) {
            throw new RuntimeException("Elemento $tag com atributo Id não encontrado no XML.");
        }
        $sha1 = config('fiscal.algoritmo') === 'sha1';
        [$hash, $opensslAlgo, $uriDigest, $uriAssin] = $sha1
            ? ['sha1', OPENSSL_ALGO_SHA1, 'http://www.w3.org/2000/09/xmldsig#sha1', 'http://www.w3.org/2000/09/xmldsig#rsa-sha1']
            : ['sha256', OPENSSL_ALGO_SHA256, 'http://www.w3.org/2001/04/xmlenc#sha256', 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256'];

        $digest = base64_encode(hash($hash, $alvo->C14N(false, false), true));

        $sig = $doc->createElementNS(self::DS, 'Signature');
        $si = $doc->createElementNS(self::DS, 'SignedInfo');
        $sig->appendChild($si);
        $este = fn (string $n, array $attrs = [], ?string $v = null) => tap($doc->createElementNS(self::DS, $n), function (DOMElement $e) use ($attrs, $v) {
            foreach ($attrs as $a => $x) {
                $e->setAttribute($a, $x);
            }
            if ($v !== null) {
                $e->appendChild($e->ownerDocument->createTextNode($v));
            }
        });
        $si->appendChild($este('CanonicalizationMethod', ['Algorithm' => 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315']));
        $si->appendChild($este('SignatureMethod', ['Algorithm' => $uriAssin]));
        $ref = $este('Reference', ['URI' => '#'.$alvo->getAttribute('Id')]);
        $tr = $este('Transforms');
        $tr->appendChild($este('Transform', ['Algorithm' => 'http://www.w3.org/2000/09/xmldsig#enveloped-signature']));
        $tr->appendChild($este('Transform', ['Algorithm' => 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315']));
        $ref->appendChild($tr);
        $ref->appendChild($este('DigestMethod', ['Algorithm' => $uriDigest]));
        $ref->appendChild($este('DigestValue', [], $digest));
        $si->appendChild($ref);

        // A assinatura fica como irmã do elemento assinado, dentro do elemento raiz (DPS / pedRegEvento).
        $alvo->parentNode->appendChild($sig);
        $chave = openssl_pkey_get_private($cert->chave);
        if (! $chave || ! openssl_sign($si->C14N(false, false), $valor, $chave, $opensslAlgo)) {
            throw new RuntimeException('Falha ao assinar o XML com o certificado.');
        }
        $sig->appendChild($este('SignatureValue', [], base64_encode($valor)));
        $ki = $este('KeyInfo');
        $xd = $este('X509Data');
        $xd->appendChild($este('X509Certificate', [], $cert->x509()));
        $ki->appendChild($xd);
        $sig->appendChild($ki);

        // saveXML do elemento raiz omite a declaração; o Sefin exige o encoding UTF-8 explícito (E1229)
        return '<?xml version="1.0" encoding="UTF-8"?>'.$doc->saveXML($doc->documentElement);
    }

    /** Confere digest e assinatura de um XML assinado (usado nos testes e na pré-validação). */
    public static function verificar(string $xml, string $tag, string $certPem): bool
    {
        $doc = new DOMDocument;
        $doc->preserveWhiteSpace = true;
        $doc->loadXML($xml);
        $alvo = $doc->getElementsByTagName($tag)->item(0);
        $si = $doc->getElementsByTagNameNS(self::DS, 'SignedInfo')->item(0);
        $dv = $doc->getElementsByTagNameNS(self::DS, 'DigestValue')->item(0)?->textContent;
        $sv = $doc->getElementsByTagNameNS(self::DS, 'SignatureValue')->item(0)?->textContent;
        $metodo = $doc->getElementsByTagNameNS(self::DS, 'SignatureMethod')->item(0)?->getAttribute('Algorithm') ?? '';
        $sha1 = str_ends_with($metodo, 'rsa-sha1');
        if (! $alvo || ! $si || ! $dv || ! $sv) {
            return false;
        }
        // o digest é calculado sem a assinatura (transform enveloped): como ela é irmã do alvo, o C14N do alvo já a exclui
        if (base64_encode(hash($sha1 ? 'sha1' : 'sha256', $alvo->C14N(false, false), true)) !== $dv) {
            return false;
        }

        return openssl_verify($si->C14N(false, false), base64_decode($sv), $certPem, $sha1 ? OPENSSL_ALGO_SHA1 : OPENSSL_ALGO_SHA256) === 1;
    }
}

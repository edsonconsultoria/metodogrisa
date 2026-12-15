<?php
// app/core/services/fiscal/XmlSigner.php
// Assinatura XMLDSig enveloped (C14N 1.0) do elemento referenciado por Id, como exigido pela NFS-e Nacional.

class NfXmlSigner
{
    private const DS = 'http://www.w3.org/2000/09/xmldsig#';

    public static function assinar(string $xml, string $tag, NfCertificado $cert): string
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->preserveWhiteSpace = true;
        $doc->loadXML($xml);
        $alvo = $doc->getElementsByTagName($tag)->item(0);
        if (!$alvo instanceof DOMElement || !$alvo->getAttribute('Id')) {
            throw new RuntimeException("Elemento $tag com atributo Id não encontrado no XML.");
        }
        $sha1 = NfseService::ALGORITMO === 'sha1';
        [$hash, $opensslAlgo, $uriDigest, $uriAssin] = $sha1
            ? ['sha1', OPENSSL_ALGO_SHA1, 'http://www.w3.org/2000/09/xmldsig#sha1', 'http://www.w3.org/2000/09/xmldsig#rsa-sha1']
            : ['sha256', OPENSSL_ALGO_SHA256, 'http://www.w3.org/2001/04/xmlenc#sha256', 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256'];

        $digest = base64_encode(hash($hash, $alvo->C14N(false, false), true));

        $el = function (string $n, array $attrs = [], ?string $v = null) use ($doc): DOMElement {
            $e = $doc->createElementNS(self::DS, $n);
            foreach ($attrs as $a => $x) {
                $e->setAttribute($a, $x);
            }
            if ($v !== null) {
                $e->appendChild($doc->createTextNode($v));
            }
            return $e;
        };

        $sig = $el('Signature');
        $si = $el('SignedInfo');
        $sig->appendChild($si);
        $si->appendChild($el('CanonicalizationMethod', ['Algorithm' => 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315']));
        $si->appendChild($el('SignatureMethod', ['Algorithm' => $uriAssin]));
        $ref = $el('Reference', ['URI' => '#' . $alvo->getAttribute('Id')]);
        $tr = $el('Transforms');
        $tr->appendChild($el('Transform', ['Algorithm' => 'http://www.w3.org/2000/09/xmldsig#enveloped-signature']));
        $tr->appendChild($el('Transform', ['Algorithm' => 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315']));
        $ref->appendChild($tr);
        $ref->appendChild($el('DigestMethod', ['Algorithm' => $uriDigest]));
        $ref->appendChild($el('DigestValue', [], $digest));
        $si->appendChild($ref);

        // A assinatura fica como irmã do elemento assinado, dentro do elemento raiz (DPS / pedRegEvento).
        $alvo->parentNode->appendChild($sig);
        $chave = openssl_pkey_get_private($cert->chave);
        if (!$chave || !openssl_sign($si->C14N(false, false), $valor, $chave, $opensslAlgo)) {
            throw new RuntimeException('Falha ao assinar o XML com o certificado.');
        }
        $sig->appendChild($el('SignatureValue', [], base64_encode($valor)));
        $ki = $el('KeyInfo');
        $xd = $el('X509Data');
        $xd->appendChild($el('X509Certificate', [], $cert->x509()));
        $ki->appendChild($xd);
        $sig->appendChild($ki);

        // O Sefin exige o encoding UTF-8 explícito (E1229)
        return '<?xml version="1.0" encoding="UTF-8"?>' . $doc->saveXML($doc->documentElement);
    }
}

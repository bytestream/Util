<?php
/**
 * @author     Michael Slusarz <slusarz@horde.org>
 * @license    http://www.horde.org/licenses/lgpl21 LGPL 2.1
 * @category   Horde
 * @package    Util
 * @subpackage UnitTests
 */
class Horde_Util_DomhtmlTest extends \PHPUnit\Framework\TestCase
{
    public function testBug9567()
    {
        $text = <<<EOT
<html>
 <head>
  <meta http-equiv=3DContent-Type content=3D"text/html; charset=3Diso-8859-1">
 </head>
 <body>
  pr=E9parer =E0 vendre d&#8217;ao=FBt&nbsp;;
 </body>
</html>
EOT;

        $expected = "préparer à vendre d’août ;";

        $dom = new Horde_Domhtml(quoted_printable_decode($text), 'iso-8859-1');

        $this->assertEquals(
            Horde_String::convertCharset($expected, 'UTF-8', 'iso-8859-1'),
            trim($dom->returnBody())
        );

        /* Newer libxml versions prefer the given charset to the META tag. */
        $this->assertContains(
            $dom->getCharset(),
            array('iso-8859-1', 'UTF-8')
        );

        /* Test auto-detect. */
        $dom = new Horde_Domhtml(quoted_printable_decode($text));

        $this->assertEquals(
            Horde_String::convertCharset($expected, 'UTF-8', 'iso-8859-1'),
            trim($dom->returnBody())
        );

        $this->assertEquals(
            'iso-8859-1',
            $dom->getCharset()
        );
    }

    public function testBug9714()
    {
        $text = "<html><body>J'ai r=E9ussi J ai r=E9ussi</body></html>";
        $expected = "J'ai réussi J ai réussi";

        $dom = new Horde_Domhtml(quoted_printable_decode($text), 'iso-8859-15');
        $this->assertEquals(
            Horde_String::convertCharset($expected, 'UTF-8', 'iso-8859-15'),
            trim($dom->returnBody())
        );

        /* iso-8859-15 is not recognized, so UTF-8 is used internally. */
        $this->assertEquals(
            'UTF-8',
            $dom->getCharset()
        );

        /* Test auto-detect. */
        $dom = new Horde_Domhtml(quoted_printable_decode($text));

        $this->assertEquals(
            Horde_String::convertCharset($expected, 'UTF-8', 'iso-8859-15'),
            trim($dom->returnBody())
        );

        /* iso-8859-1 is used for auto-detection, or its superset windows-1252
         * by newer libxml versions. */
        $this->assertContains(
            $dom->getCharset(),
            array('iso-8859-1', 'windows-1252')
        );
    }

    public function testBug9992()
    {
        $text = base64_decode('dGVzdDogtbno6bvtu+nt/eHpu7797Txicj4K');
        $expected = 'test: ľščéťíťéíýáéťžýí<br/>';

        $dom = new Horde_Domhtml($text, 'iso-8859-2');
        $this->assertEquals(
            Horde_String::convertCharset($expected, 'UTF-8', 'iso-8859-2'),
            /* Only older libxml versions add a P tag. */
            strtr(trim($dom->returnBody()), array("\n" => '', '<p>' => '', '</p>' => ''))
        );

        $this->assertEquals(
            'UTF-8',
            $dom->getCharset()
        );
    }

    public function testIterator()
    {
        $text = file_get_contents(__DIR__ . '/fixtures/domhtml_test.html');
        $dom = new Horde_Domhtml($text);

        $tags = array(
            'html',
            'body',
            'div',
            'head',
            'title'
        );

        foreach ($dom as $node) {
            if ($node instanceof DOMElement) {
                if ($node->tagName != reset($tags)) {
                    $this->fail('Wrong tag name.');
                }
                array_shift($tags);
            }
        }
    }

    public function testHrefSpaces()
    {
        $text = <<<EOT
<html>
 <body>
  <a href="  http://foo.example.com/">Foo</a>
 </body>
</html>
EOT;

        $dom = new Horde_Domhtml($text, 'UTF-8');

        foreach ($dom as $val) {
            if (($val instanceof DOMElement) &&
                ($val->tagName == 'a')) {
                $this->assertEquals(
                    '  http://foo.example.com/',
                    $val->getAttribute('href')
                );
            }
        }

        $this->assertEquals(
            'UTF-8',
            $dom->getCharset()
        );
    }

    public function testHeadGeneration()
    {
        $dom = new Horde_Domhtml('<div>foo</div>');
        $head = $dom->getHead();

        $this->assertNull($head->previousSibling);

        $this->assertEquals(
            'iso-8859-1',
            $dom->getCharset()
        );
    }

    public function testBodyGeneration()
    {
        $dom = new Horde_Domhtml('<div>foo</div>');
        $body = $dom->getBody();

        $this->assertEquals(
            1,
            $body->childNodes->length
        );

        $this->assertEquals(
            'div',
            $body->childNodes->item(0)->tagName
        );
    }

    public function testReturnHtmlCharset()
    {
        $dom = new Horde_Domhtml('<html><body><div>préparer à vendre d’août</div></body></html>', 'UTF-8');

        /* Depending on the libxml version, more characters than necessary are
         * returned as entities. */
        foreach (array('UTF-8', 'iso-8859-1') as $charset) {
            $html = $dom->returnHtml(array('charset' => $charset));
            $this->assertStringContainsString(
                '<div>préparer à vendre d’août</div>',
                html_entity_decode(Horde_String::convertCharset($html, $charset, 'UTF-8'))
            );
        }
    }

    public function testReturnHtmlCharsetOnlyEncodesMissingCharacters()
    {
        $dom = new Horde_Domhtml(
            '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
            . '<style>.größe{color:red}</style></head><body><p>d’août</p></body></html>',
            'UTF-8'
        );

        $html = Horde_String::convertCharset(
            $dom->returnHtml(array('charset' => 'iso-8859-1')),
            'iso-8859-1',
            'UTF-8'
        );
        $this->assertStringContainsString('<style>.größe{color:red}</style>', $html);
        $this->assertStringContainsString('<p>d&#x2019;août</p>', $html);
    }

    public function testReturnHtmlWithoutEncodingTag()
    {
        $dom = new Horde_Domhtml('<!-- foo --><div>bar</div>', 'UTF-8');

        $html = $dom->returnHtml();
        $this->assertStringNotContainsString('?xml', $html);
        $this->assertStringContainsString('<!-- foo -->', $html);
    }

    public function testReturnHtmlMetaCharset()
    {
        $dom = new Horde_Domhtml('<html><body><div>foo</div></body></html>', 'UTF-8');

        $this->assertMatchesRegularExpression(
            '/"text\/html; charset=utf-8"/',
            $dom->returnHtml(array('metacharset' => true))
        );
    }

}

<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
    <channel>
        <title><{$channel_title}></title>
        <link><{$channel_link}></link>
        <description><{$channel_desc}></description>
        <lastBuildDate><{$channel_lastbuild}></lastBuildDate>
        <generator>XOOPS</generator>
        <language><{$channel_language}></language>
        <image>
            <title><{$channel_title}></title>
            <url><{$image_url}></url>
            <link><{$channel_link}></link>
        </image>
        <{foreach item=item from=$items|default:null}>
            <item>
                <title><{$item.title}></title>
                <link><{$item.link}></link>
                <description><{$item.description}></description>
                <pubDate><{$item.pubdate}></pubDate>
                <guid><{$item.link}></guid>
            </item>
        <{/foreach}>
    </channel>
</rss>

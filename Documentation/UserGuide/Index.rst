.. include:: ../Includes.txt


.. _user-guide:

==========
User guide
==========

Select a page in the page tree first. AI Assistant and the page-module
panel both use that page.

.. contents::
   :local:
   :depth: 1

.. _user-guide-seo-tab:

SEO score
=========

Open :guilabel:`AI Universe > AI Assistant`. The module opens on
:guilabel:`SEO`.

*  The tab shows the SEO checks for the selected page: SEO title, meta
   description and focus keyphrase.
*  :guilabel:`Ask AI Agent` opens the agent with that finding. Review the
   result before it is stored.
*  Title, meta description and keywords are written from the page module.
   The tab links there.

.. figure:: ../Images/seo-module.png
   :alt: AI Assistant SEO tab with the SEO score for the selected page
   :class: with-border with-shadow
   :zoom: lightbox

   SEO score and findings for the selected page.

.. _user-guide-page-module:

SEO meta data
=============

Open the page module: :guilabel:`Content > Layout` on TYPO3 v14, or
:guilabel:`Web > Page` on TYPO3 v13.

1. Select a page that is not hidden. A hidden page does not show the
   panel.
2. Open :guilabel:`Optimize AI-SEO`.
3. Generate suggestions for the SEO title, the meta description or the
   keywords.
4. Pick one suggestion and save the page.

Free writes those three page fields. A strip above the panel links to
`T3AI Premium <https://t3planet.de/en/t3ai-typo3-extension>`__ for the
features in :ref:`what-premium-offers`.

.. figure:: ../Images/page-seo.png
   :alt: Page module with Optimize AI-SEO open on Title
   :class: with-border with-shadow
   :zoom: lightbox

   :guilabel:`Optimize AI-SEO` on the page module.

.. _user-guide-rte:

Rich-text editor
================

In a content element, the T3AI buttons can:

*  generate text from a prompt;
*  rewrite the current text;
*  run a prepared command;
*  ask for writing assistance.

Read the result, then insert it into the element and save the record.

.. _user-guide-agent:

Ask AI Agent
============

The agent window is the AI Foundation agent. In this edition it can:

*  generate the SEO title, meta description and keywords of a page;
*  search Pixabay and save one photo into ``fileadmin/nst3ai``.

A request for a feature from :ref:`what-premium-offers` shows the upgrade
message. Open :guilabel:`Explore T3AI Premium` for that list.

.. _user-guide-pixabay:

Pixabay photo
=============

Ask AI Agent to search Pixabay and save one photo. The file is stored in
``fileadmin/nst3ai`` on the default file storage.

The Pixabay API key is set in AI Foundation, see :ref:`configuration-pixabay`.
The download accepts only ``https`` URLs on ``pixabay.com`` or a
``*.pixabay.com`` host.

.. _user-guide-mcp:

MCP tools
=========

AI Foundation exposes the same two actions as MCP tools:

*  generate and save the SEO title, meta description and keywords of a
   page;
*  search Pixabay and save one photo into ``fileadmin/nst3ai``.

The tools follow the same permissions as the backend: the user needs the
AI Assistant module, and saving SEO text also needs permission to edit
that page.

.. _user-guide-premium:

Explore T3AI Premium
====================

The second tab of AI Assistant lists :ref:`what-premium-offers`:

*  AI Agent for new pages, translation, blogs, news and queues
*  Advanced SEO (scores, mass optimize, schema, social meta)
*  Translation of pages, content and records
*  AI page creation
*  Images and further stock libraries
*  AI Crawlers

Each card links to the Premium documentation and to
:guilabel:`Upgrade to Premium`.

.. figure:: ../Images/explore-premium.png
   :alt: Explore T3AI Premium tab listing Premium features
   :class: with-border with-shadow
   :zoom: lightbox

   What Premium offers: AI Agent, advanced SEO, translation, page
   creation, images and AI Crawlers.

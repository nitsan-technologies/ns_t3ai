.. include:: ../Includes.txt


.. _configuration:

=============
Configuration
=============

T3AI Free does not store its own OpenAI or Gemini key. Text generation uses
the provider configured in **AI Foundation**.

.. _quick-configuration:
.. _configuration-provider:

AI provider
===========

Open :guilabel:`AI Universe` and set up one of these:

*  **T3Planet Credits.** Free SEO and RTE requests are recorded on the
   extension key ``ns_t3ai`` in the AI Foundation Credits and AI Usage
   screens.
*  **Your own provider.** Test it in AI Foundation. Leave the area
   provider on ``default`` to use the AI Foundation default provider, or
   choose a provider for the SEO area and the content area.

Settings stored for this extension:

``defaultProviderForSeo``
   Provider for SEO title, description and keywords. ``default`` uses the
   AI Foundation default.

``defaultProviderForContent``
   Provider for RTE text.

``openAiPromptPrefixPageTitle``
   Instruction used when generating SEO titles.

``openAiPromptPrefixDescription``
   Instruction used when generating meta descriptions.

``openAiPromptPrefixKeywords``
   Instruction used when generating keywords.

``pixabayAccessKey``
   Pixabay API key for stock-photo search.

A value already stored in the TYPO3 extension configuration is kept when
the AI Foundation value for the same key is still empty.

First SEO text
==============

After the provider is ready:

1. Select a page in the page tree.
2. Open :guilabel:`AI Universe > AI Assistant`.
3. Stay on :guilabel:`SEO` for the free checks.
4. On the page module (:guilabel:`Content > Layout` on TYPO3 v14,
   :guilabel:`Web > Page` on TYPO3 v13), generate an SEO title, meta
   description or keywords, review the suggestions and save.

.. _configuration-pixabay:

Pixabay
=======

Pixabay is optional. Add the API key under
:guilabel:`AI Universe > AI Features > Media (images) > Pixabay`
(``pixabayAccessKey``).

Search and save run from Ask AI Agent, not on a tab of AI Assistant.
See :ref:`user-guide-pixabay`. The file is stored in the folder
``nst3ai`` on the default file storage. The download accepts only
``https`` URLs on ``pixabay.com`` or a ``*.pixabay.com`` host.

.. _configuration-rte:

Rich-text editor
================

The extension registers the RTE preset ``nst3ai`` and selects it as
``RTE.default.preset`` and as the preset for ``tt_content.bodytext``.
A site that sets its own RTE preset must include the free T3AI toolbar
items, or editors will not see the buttons.

.. _configuration-access:

Access
======

Administrators can use the assistant right away. Other backend users need
the module and page permissions described in :ref:`access-rights`.

..  toctree::
   :maxdepth: 2
   :titlesonly:

   AccessRights/Index

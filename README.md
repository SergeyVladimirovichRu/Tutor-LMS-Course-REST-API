# Tutor-LMS-Course-REST-API
Adds POST endpoint to create Tutor LMS courses via REST.


## Как подключить собственный плагин

1. В шапке главного файла вашего плагина добавьте строку:
   ```php
   /*
   Plugin Name:   My Awesome Plugin
   Urep Endpoints: create, update, delete
   */
   ```
2. Реализуйте функции-обработчики в формате `{plugin_slug}_{action}_handler`:
   ```php
   function my_awesome_plugin_create_handler( $unused, $body, $request ) {
       // логика создания ресурса
       return [ 'success' => true, 'id' => 42 ];
   }
   ```
3. Активируйте «Universal REST Endpoint» и ваш плагин — эндпоинты будут доступны автоматически:

   ```
   POST https://example.com/wp-json/urep/v1/my-awesome-plugin/create
   ```

Теперь вам не нужно вручную прописывать `add_filter()` — плагин найдёт все декларативные эндпоинты и подхватит их сам.
